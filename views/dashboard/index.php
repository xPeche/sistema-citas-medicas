<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="content">
    <div class="page-header">
        <div>
            <p class="eyebrow">Resumen operativo</p>
            <h2>Dashboard</h2>
        </div>
        <a href="/?page=citas" class="btn btn-secondary">Ver agenda</a>
    </div>

    <div class="stats-grid">
        <article class="card stat-card">
            <span class="stat-label">Pacientes</span>
            <strong><?= (int) ($stats['pacientes'] ?? 0); ?></strong>
            <small>Registrados</small>
        </article>
        <article class="card stat-card">
            <span class="stat-label">Citas hoy</span>
            <strong><?= (int) ($stats['citas_hoy'] ?? 0); ?></strong>
            <small>Programadas</small>
        </article>
        <article class="card stat-card">
            <span class="stat-label">Pendientes</span>
            <strong><?= (int) ($stats['pendientes'] ?? 0); ?></strong>
            <small>Por confirmar</small>
        </article>
        <article class="card stat-card">
            <span class="stat-label">Canceladas</span>
            <strong><?= (int) ($stats['canceladas'] ?? 0); ?></strong>
            <small>Últimos registros</small>
        </article>
    </div>

    <div class="calendar-layout">
        <div class="panel calendar-card">
            <div class="panel-header">
                <h3>Calendario de citas</h3>
                <span class="calendar-month-label"><?= date('F Y'); ?></span>
            </div>

            <div class="calendar-grid">
                <?php foreach (['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $dayName): ?>
                    <div class="calendar-weekday"><?= $dayName; ?></div>
                <?php endforeach; ?>

                <?php foreach ($calendarDays as $day): ?>
                    <?php $dayKey = $day['date']->format('Y-m-d'); ?>
                    <div class="calendar-day <?= $day['isCurrentMonth'] ? '' : 'is-other-month'; ?> <?= $day['isToday'] ? 'is-today' : ''; ?>">
                        <span class="calendar-date"><?= $day['day']; ?></span>
                        <?php foreach ($day['items'] as $cita): ?>
                            <span class="calendar-pill"><?= htmlspecialchars(($cita['paciente'] ?? 'Cita')); ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="panel compact-panel">
            <div class="panel-header">
                <h3>Próximas citas</h3>
                <a href="/?page=citas" class="btn btn-primary small">Nueva cita</a>
            </div>

            <ul class="agenda-list">
                <?php if (!empty($stats['citas_proximas'])): ?>
                    <?php foreach ($stats['citas_proximas'] as $cita): ?>
                        <li class="agenda-item">
                            <div class="agenda-time"><?= htmlspecialchars(date('d/m', strtotime($cita['fechaCita']))); ?></div>
                            <div class="agenda-content">
                                <strong><?= htmlspecialchars($cita['paciente'] ?? 'Sin paciente'); ?></strong>
                                <small><?= htmlspecialchars($cita['medico'] ?? 'Sin médico'); ?></small>
                            </div>
                            <span class="badge badge-status"><?= htmlspecialchars($cita['estado'] ?? 'Pendiente'); ?></span>
                        </li>
                    <?php endforeach; ?>
                <?php else: ?>
                    <li class="empty-state small">No existen citas registradas.</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
