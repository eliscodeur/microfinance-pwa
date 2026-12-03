/**
 * GESTIONNAIRE DE BASE DE DONNÉES (Multi-Agent & Offline-First)
 */

let dbInstance = null;
let currentInstanceMatricule = null;

/**
 * Récupère l'instance Dexie de l'agent actuellement connecté.
 */
export function getAgentDB(matriculeOverride = null) {
    const matricule =
        matriculeOverride || localStorage.getItem("current_agent_matricule");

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
        event.matricule || localStorage.getItem("current_agent_matricule");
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
            matricule: matricule || localStorage.getItem("current_agent_matricule"),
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

                // 3. Fusion des retraits dans les cycles
                if (data.cycles?.length) {
                    const normalizedCycles = data.cycles.map((cycle) => {
                        // On filtre les retraits envoyés par l'API pour ce cycle spécifique
                        const retraitsAssocies = (data.retraits || []).filter(
                            (r) =>
                                r.cycle_uid === cycle.cycle_uid ||
                                Number(r.cycle_id) === Number(cycle.id),
                        );

                        // Calcul de la somme des retraits
                        const sommeRetraits = retraitsAssocies.reduce(
                            (total, r) => total + Number(r.montant),
                            0,
                        );

                        return {
                            ...cycle,
                            id: isNaN(cycle.id) ? cycle.id : Number(cycle.id),
                            synced: 1,
                           
                            liste_retraits: retraitsAssocies,
                            total_retraits_cumule: sommeRetraits,
                         
                            solde_net_final: Number(
                                cycle.solde_restant_net || 0,
                            ),
                        };
                    });

                    await database.cycles.bulkPut(normalizedCycles);
                }

                // 4. Collectes
                if (data.collectes?.length) {
                    const normalizedCollectes = data.collectes.map((coll) => ({
                        ...coll,
                        id: isNaN(coll.id) ? coll.id : Number(coll.id),
                        synced: 1,
                    }));
                    await database.collectes.bulkPut(normalizedCollectes);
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
