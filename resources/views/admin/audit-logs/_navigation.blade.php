<ul class="nav nav-tabs mb-4" aria-label="Registres d’audit">
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.audit-logs.index', 'admin.audit-logs.export') ? 'active' : '' }}"
            href="{{ route('admin.audit-logs.index') }}">
            <i class="bi bi-shield-check me-1"></i>Utilisateurs admin
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.audit-logs.agents.*') ? 'active' : '' }}"
            href="{{ route('admin.audit-logs.agents.index') }}">
            <i class="bi bi-people me-1"></i>Agents de terrain
        </a>
    </li>
</ul>
