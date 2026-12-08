/**
 * GESTIONNAIRE DE BASE DE DONNÉES (Multi-Agent & Offline-First)
 */

let dbInstance = null;
let currentInstanceMatricule = null;

export function getCurrentAgentMatricule() {
    return sessionStorage.getItem("current_agent_matricule");
}

export function getAgentLastSync(matricule = getCurrentAgentMatricule()) {
    if (!matricule) return null;

    const key = `last_sync_${matricule}`;
    const lastSync = localStorage.getItem(key);
    if (lastSync) return lastSync;

    if (localStorage.getItem("current_agent_matricule") !== matricule) return null;

    const legacyLastSync = localStorage.getItem("last_sync");
    if (legacyLastSync) localStorage.setItem(key, legacyLastSync);
    return legacyLastSync;
}

/**
 * Récupère l'instance Dexie de l'agent actuellement connecté.
 */
export function getAgentDB(matriculeOverride = null) {
    const matricule = matriculeOverride || getCurrentAgentMatricule();

    if (!matricule) {
        dbInstance = null;
        return null;
    }

    if (dbInstance !== null && currentInstanceMatricule !== matricule) {
        dbInstance.close(); // On ferme la connexion physique à la base A
        dbInstance = null; // On efface l'objet de la mémoire
        currentInstanceMatricule = null;
    }

    if (dbInstance) return dbInstance;

    // Création de la nouvelle base
    const db = new Dexie(`TontineDB_${matricule}`);
    db.version(4).stores({
        agents: "id, matricule, synced",
        clients: "id, nom, prenom, telephone",
        carnets: "id, client_id, numero",
        cycles: "++id, &cycle_uid, carnet_id, statut, synced",
        collectes: "++id, &collecte_uid, cycle_uid, cycle_id, synced",
        bonus_en_attente: "id, agent_id, type, statut, date_attribution",
        paiements_valides: "id, reference, montant_total, type, created_at",
        agent_stats: "id",
        sync_batches:
            "id, sync_uuid, status, nb_collectes, total_montant, nb_cycles, created_at",
    });
    db.version(5).stores({
        activity_events: "&uuid, matricule, occurred_at, synced, event",
    });
    db.version(6).stores({
        activity_events:
            "&uuid, matricule, occurred_at, synced, event, device_id, sequence, entity_type, entity_uid",
    });

    dbInstance = db;
    currentInstanceMatricule = matricule;
    return db;
}


export const db = {
    get clients() {
        return getAgentDB()?.clients;
    },
    get carnets() {
        return getAgentDB()?.carnets;
    },
    get cycles() {
        return getAgentDB()?.cycles;
    },
    get collectes() {
        return getAgentDB()?.collectes;
    },
    get agent_stats() {
        return getAgentDB()?.agent_stats;
    },
    get sync_batches() {
        return getAgentDB()?.sync_batches;
    },
    get activity_events() {
        return getAgentDB()?.activity_events;
    },
    open: () => getAgentDB()?.open(),
    isOpen: () => getAgentDB()?.isOpen() ?? false,
    table: (name) => getAgentDB()?.table(name),
};

function createUuid() {
    if (typeof crypto !== "undefined" && crypto.randomUUID) {
        return crypto.randomUUID();
    }

    return ([1e7] + -1e3 + -4e3 + -8e3 + -1e11).replace(/[018]/g, (c) =>
        (c ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (c / 4)))).toString(16),
    );
}

export async function appendActivityEvent(database, event) {
    const matricule =
        event.matricule || getCurrentAgentMatricule();
    if (!database || !matricule) {
        throw new Error("Impossible d’enregistrer l’audit sans agent identifié.");
    }

    const lastEvent = await database.activity_events.orderBy("sequence").last();
    const deviceKey = "pwa_device_id";
    let deviceId = localStorage.getItem(deviceKey);
    if (!deviceId) {
        deviceId = createUuid();
        localStorage.setItem(deviceKey, deviceId);
    }

    const record = {
        ...event,
        uuid: createUuid(),
        matricule,
        device_id: deviceId,
        sequence: (lastEvent?.sequence || 0) + 1,
        occurred_at: new Date().toISOString(),
        connectivity:
            event.connectivity || (navigator.onLine ? "online" : "offline"),
        synced: 0,
    };

    await database.activity_events.add(record);
    return record;
}

export async function recordAgentActivity(event, matricule = null) {
    const database = getAgentDB(matricule);
    if (!database) {
        throw new Error("Base locale indisponible pour le journal d’audit.");
    }
    if (!database.isOpen()) await database.open();

    let record;
    await database.transaction("rw", database.activity_events, async () => {
        record = await appendActivityEvent(database, {
            ...event,
            matricule: matricule || getCurrentAgentMatricule(),
        });
    });
    return record;
}

/**
 * Remplit la base de données avec les données du serveur
 */
export async function populateDatabase(data, options = {}) {
    const database = getAgentDB();
    if (!database) throw new Error("Base de données non initialisée.");

    if (!data) return false;

    try {
        const replaceAll = options.replaceAll === true;

        await database.transaction(
            "rw",
            [
                database.clients,
                database.carnets,
                database.cycles,
                database.collectes,
                database.agents,
                database.bonus_en_attente,
                database.paiements_valides,
                database.agent_stats,
                database.sync_batches,
            ],
            async () => {
                if (replaceAll) {
                    await database.collectes.clear();
                    await database.cycles.clear();
                    await database.carnets.clear();
                    await database.clients.clear();
                    await database.bonus_en_attente.clear();
                    await database.paiements_valides.clear();
                    await database.agent_stats.clear();
                    await database.sync_batches.clear();
                }

                // 1. Mise à jour de l'agent (pour le pin_hash notamment)
                if (data.agent) {
                    await database.agents.put({
                        ...data.agent,
                        synced: 1,
                        id: Number(data.agent.id),
                    });
                }

                // 2. Clients et Carnets
                if (data.clients?.length)
                    await database.clients.bulkPut(data.clients);
                if (data.carnets?.length)
                    await database.carnets.bulkPut(data.carnets);
                if (data.sync_batches?.length)
                    await database.sync_batches.bulkPut(data.sync_batches);

                // Les IDs locaux sont auto-incrémentés et peuvent différer des IDs serveur.
                const normalizeId = (value) => {
                    const id = Number(value);
                    return Number.isSafeInteger(id) && id > 0 ? id : null;
                };
                const existingCycles = await database.cycles.toArray();
                const cyclesByUid = new Map(
                    existingCycles
                        .filter((cycle) => cycle.cycle_uid != null)
                        .map((cycle) => [String(cycle.cycle_uid), cycle]),
                );
                const occupiedCycleIds = new Map(
                    existingCycles.map((cycle) => [String(cycle.id), cycle]),
                );
                const localCycleIds = new Map();
                const serverCycleIds = new Map();

                // 3. Fusion des cycles et des retraits sans remplacer les clés locales.
                for (const cycle of data.cycles || []) {
                    const cycleUid = cycle.cycle_uid == null
                        ? null
                        : String(cycle.cycle_uid);
                    const existing = cycleUid ? cyclesByUid.get(cycleUid) : null;
                    const serverId = normalizeId(cycle.id);
                    const serverIdOccupied = serverId !== null
                        && occupiedCycleIds.has(String(serverId));
                    const localId = existing?.id
                        ?? (serverId !== null && !serverIdOccupied ? serverId : null);

                    const retraitsAssocies = (data.retraits || [])
                        .filter((retrait) =>
                            retrait.cycle_uid === cycle.cycle_uid
                            || Number(retrait.cycle_id) === Number(cycle.id),
                        )
                        .map((retrait) => ({
                            ...retrait,
                            cycle_id: localId ?? retrait.cycle_id,
                            cycle_uid: retrait.cycle_uid || cycle.cycle_uid,
                        }));
                    const sommeRetraits = retraitsAssocies.reduce(
                        (total, retrait) => total + Number(retrait.montant),
                        0,
                    );
                    const normalizedCycle = {
                        ...cycle,
                        synced: 1,
                        liste_retraits: retraitsAssocies,
                        total_retraits_cumule: sommeRetraits,
                        solde_net_final: Number(cycle.solde_restant_net || 0),
                    };

                    if (localId === null) {
                        delete normalizedCycle.id;
                    } else {
                        normalizedCycle.id = localId;
                    }

                    const savedId = localId === null
                        ? await database.cycles.add(normalizedCycle)
                        : await database.cycles.put(normalizedCycle);

                    if (cycleUid) {
                        localCycleIds.set(cycleUid, savedId);
                        cyclesByUid.set(cycleUid, {
                            ...normalizedCycle,
                            id: savedId,
                        });
                    }
                    if (serverId !== null) {
                        serverCycleIds.set(String(serverId), savedId);
                    }
                    occupiedCycleIds.set(String(savedId), {
                        ...normalizedCycle,
                        id: savedId,
                    });
                }

                // 4. Fusion des collectes par UID pour éviter les collisions de clés uniques.
                const existingCollectes = await database.collectes.toArray();
                const collectesByUid = new Map(
                    existingCollectes
                        .filter((collecte) => collecte.collecte_uid != null)
                        .map((collecte) => [String(collecte.collecte_uid), collecte]),
                );
                const occupiedCollecteIds = new Set(
                    existingCollectes.map((collecte) => String(collecte.id)),
                );

                for (const collecte of data.collectes || []) {
                    const collecteUid = collecte.collecte_uid == null
                        ? null
                        : String(collecte.collecte_uid);
                    const existing = collecteUid
                        ? collectesByUid.get(collecteUid)
                        : null;
                    const serverId = normalizeId(collecte.id);
                    const localId = existing?.id
                        ?? (serverId !== null && !occupiedCollecteIds.has(String(serverId))
                            ? serverId
                            : null);
                    const cycleUid = collecte.cycle_uid == null
                        ? null
                        : String(collecte.cycle_uid);
                    const localCycleId = (cycleUid && localCycleIds.get(cycleUid))
                        ?? serverCycleIds.get(String(collecte.cycle_id));
                    const normalizedCollecte = {
                        ...collecte,
                        synced: 1,
                    };

                    if (localId === null) {
                        delete normalizedCollecte.id;
                    } else {
                        normalizedCollecte.id = localId;
                    }
                    if (localCycleId !== undefined) {
                        normalizedCollecte.cycle_id = localCycleId;
                    }

                    const savedId = localId === null
                        ? await database.collectes.add(normalizedCollecte)
                        : await database.collectes.put(normalizedCollecte);

                    if (collecteUid) {
                        collectesByUid.set(collecteUid, {
                            ...normalizedCollecte,
                            id: savedId,
                        });
                    }
                    occupiedCollecteIds.add(String(savedId));
                }

                if (data.bonus_en_attente) {
                    try {
                        await database.bonus_en_attente.clear();
                        if (data.bonus_en_attente.length > 0) {
                            await database.bonus_en_attente.bulkPut(
                                data.bonus_en_attente,
                            );
                        }
                    } catch (error) {}
                }

                if (data.historique_paiements) {
                    try {
                        await database.paiements_valides.clear();
                        if (data.historique_paiements.length > 0) {
                            await database.paiements_valides.bulkPut(
                                data.historique_paiements,
                            );
                        }
                    } catch (error) {}
                }

                if (data.stats_performance && data.agent) {
                    try {
                        await database.agent_stats.put({
                            id: Number(data.agent.id), // Utilise l'ID de l'agent comme clé unique
                            volume_historique_global: Number(
                                data.stats_performance
                                    .volume_historique_global || 0,
                            ),
                            total_historique_cycles_termines: Number(
                                data.stats_performance
                                    .total_historique_cycles_termines || 0,
                            ),
                            historique_courbe:
                                data.stats_performance.historique_courbe || [], // Le tableau complet pour le graphique
                        });
                    } catch (error) {}
                }
            },
        );
        return true;
    } catch (error) {
        throw error;
    }
}
/**
 * Gestionnaire métier pour les recherches et cycles
 */
export const DBManager = {
    async searchCarnets(query) {
        const database = getAgentDB();
        if (!database) return [];
        const term = query.toLowerCase();

        const allClients = await database.clients.toArray();
        const filteredClientIds = allClients
            .filter((c) =>
                (c.nom + " " + c.prenom).toLowerCase().includes(term),
            )
            .map((c) => c.id);

        const carnets = await database.carnets
            .filter(
                (car) =>
                    car.numero.toLowerCase().includes(term) ||
                    filteredClientIds.includes(car.client_id),
            )
            .toArray();

        return carnets.map((car) => {
            const client = allClients.find((c) => c.id === car.client_id);
            return {
                ...car,
                client_nom: client
                    ? `${client.nom} ${client.prenom}`
                    : "Inconnu",
            };
        });
    },

    async getActiveCycle(carnetId) {
        const database = getAgentDB();
        if (!database) return null;
        return database.cycles
            .where("carnet_id")
            .equals(isNaN(carnetId) ? carnetId : Number(carnetId))
            .filter((c) => c.statut === "en_cours")
            .first();
    },
};
