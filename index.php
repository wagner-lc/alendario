<?php

require_once __DIR__ . '/config/sessao.php';

if (empty($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#16794b">
<meta
    name="csrf-token"
    content="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
>

<title>Alendário</title>

<script>
    // Manifesto gerado no próprio navegador
    const baseUrl = window.location.origin;

    const manifestData = {
        id: baseUrl + "/",
        name: "Alendário",
        short_name: "Alendário",
        description: "Calendário pessoal de trabalho e registro de ponto.",
        lang: "pt-BR",
        start_url: baseUrl + "/",
        scope: baseUrl + "/",
        display: "standalone",
        background_color: "#ffffff",
        theme_color: "#16794b",
        icons: [
            {
                src: baseUrl + "/assets/img/pwa-192.png",
                sizes: "192x192",
                type: "image/png",
                purpose: "any"
            },
            {
                src: baseUrl + "/assets/img/pwa-512.png",
                sizes: "512x512",
                type: "image/png",
                purpose: "any"
            }
        ]
    };

    const manifestBlob = new Blob(
        [JSON.stringify(manifestData)],
        { type: "application/json" }
    );

    const manifestURL = URL.createObjectURL(manifestBlob);

    const manifestLink = document.createElement("link");

    manifestLink.rel = "manifest";
    manifestLink.href = manifestURL;

    document.head.appendChild(manifestLink);
</script>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="assets/css/style.css?v=2">
</head>

<body>
<div class="app">

<header id="header">
    <div class="logo">
        <div class="logo-icon"><i class="fa-regular fa-calendar-check"></i></div>
        <div><strong>Alendário</strong><small>Jornada pessoal</small></div>
    </div>
    <details class="mobile-account-menu">

        <summary aria-label="Mais opções">
            <i class="fa-solid fa-ellipsis-vertical"></i>
        </summary>

        <div class="mobile-account-dropdown">

            <form method="POST" action="logout.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                >

                <button type="submit">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    <span>Sair da conta</span>
                </button>

            </form>

        </div>

    </details>
</header>
<nav id="menu" aria-label="Navegação principal">
    <button class="nav-item active" data-page="homePage" title="Início"><i class="fa-regular fa-calendar-days"></i><span>Início</span></button>
    <button class="nav-item" data-page="pointsPage" title="Pontos"><i class="fa-regular fa-clock"></i><span>Pontos</span></button>
    <button class="nav-item" data-page="absencePage" title="Ausências"><i class="fa-solid fa-umbrella-beach"></i><span>Ausências</span></button>
    <button class="nav-item" data-page="summaryPage" title="Resumo"><i class="fa-solid fa-chart-simple"></i><span>Resumo</span></button>
    <form class="logout-desktop-form" method="POST" action="logout.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <button type="submit" class="logout-desktop-btn">
            <i class="fa-solid fa-arrow-right-from-bracket"></i>
            <span>Sair</span>
        </button>

    </form>
</nav>

<main>

<!-- INÍCIO -->
<section class="page active" id="homePage">

    <div class="welcome">
        <div>
            <span class="eyebrow">SEU PAINEL</span>
            <h1>Olá! 👋</h1>
            <p class="subtitle">Acompanhe sua jornada de trabalho.</p>
        </div>
        <div class="today-label" id="todayLabel"></div>
    </div>

    <div class="home-back-bar" id="homeBackBar">
        <button type="button" class="back-btn" id="backToAbsences">
            <i class="fa-solid fa-chevron-left"></i>
            <span>Voltar para ausências</span>
        </button>
        <span id="viewingPeriodLabel"></span>
    </div>

    <!-- REGISTROS DO DIA PRIMEIRO -->
    <section class="panel">
        <div class="day-heading">
            <div>
                <span class="eyebrow">REGISTROS DO DIA</span>
                <h2 id="selectedDateTitle"></h2>
            </div>
            <span class="status" id="dayStatus"></span>
        </div>

        <div class="timer-card">
            <div class="timer-content">
                <div class="timer-copy">
                    <span id="timerState">PRONTO PARA COMEÇAR?</span>
                    <strong id="timerDisplay">00:00:00</strong>
                    <small id="timerHint">Registre sua entrada para iniciar.</small>
                </div>
                <div class="planned-info">
                    <div class="planned-info-labels">
                        <span>Horário previsto</span>
                        <span id="plannedDuration">8h00 previstas</span>
                    </div>
                    <strong id="plannedShift">09:00 – 17:30</strong>
                </div>
            </div>
            <button class="timer-btn" id="timerBtn">
                <i class="fa-solid fa-play"></i><span>Entrada</span>
            </button>
        </div>

        <div class="today-records" id="todayRecords"></div>
    </section>

    <!-- CALENDÁRIO -->
    <section class="panel">
        <div class="panel-heading">
            <div>
                <span class="eyebrow">AGENDA</span>
                <h2 id="monthTitle"></h2>
            </div>
            <div class="month-controls">
                <button id="prevMonth" aria-label="Mês anterior"><i class="fa-solid fa-chevron-left"></i></button>
                <button id="nextMonth" aria-label="Próximo mês"><i class="fa-solid fa-chevron-right"></i></button>
            </div>
        </div>

        <div class="calendar-grid weekdays">
            <span>SEG</span><span>TER</span><span>QUA</span>
            <span>QUI</span><span>SEX</span><span>SÁB</span><span>DOM</span>
        </div>
        <div class="calendar-grid" id="calendarGrid"></div>

        <!-- LEGENDA COMPLETA -->
        <div class="legend" id="calendarLegend"></div>
    </section>

</section>

<!-- PONTOS -->
<section class="page" id="pointsPage">
    <div class="page-heading">
        <span class="eyebrow">HISTÓRICO</span>
        <h1>Registros de pontos</h1>
        <p>Consulte seus horários registrados por mês.</p>
    </div>

    <div class="panel">
        <div class="panel-heading">
            <h2>Histórico</h2>
            <div class="month-picker-wrap">
                <label for="pointsMonthPicker">Consultar mês</label>
                <input type="month" class="month-picker" id="pointsMonthPicker">
            </div>
        </div>
        <div class="record-list" id="pointsList"></div>
    </div>
</section>

<!-- AUSÊNCIAS -->
<section class="page" id="absencePage">
    <div class="page-heading">
        <span class="eyebrow">PLANEJAMENTO</span>
        <h1>Folgas e ausências</h1>
        <p>Registre períodos ou repita determinados dias da semana.</p>
    </div>

    <div class="absence-actions" id="absenceActions"></div>

    <button class="recurring-action" id="openRecurring">
        <i class="fa-solid fa-repeat"></i>
        <span>
            <strong>Repetir dias da semana</strong>
            <small>Ex.: todos os sábados e domingos ou todas as terças-feiras</small>
        </span>
        <i class="fa-solid fa-chevron-right"></i>
    </button>

    <div class="panel">
        <div class="panel-heading absence-panel-heading">
            <h2>Períodos registrados</h2>
            <div class="absence-filter">
                <label for="absenceFilter">Filtrar</label>
                <select id="absenceFilter" class="month-picker">
                    <option value="all">Todos os tipos</option>
                </select>
            </div>
        </div>
        <div class="record-list" id="absenceList"></div>
    </div>
</section>

<!-- RESUMO -->
<section class="page" id="summaryPage">
    <div class="page-heading">
        <span class="eyebrow">ACOMPANHAMENTO</span>
        <h1>Resumo e saldo</h1>
        <p>Uma visão geral da sua jornada.</p>
    </div>

    <div class="panel summary-month-panel">
        <div class="month-picker-wrap">
            <label for="summaryMonthPicker">Consultar mês</label>
            <input type="month" class="month-picker" id="summaryMonthPicker">
        </div>
    </div>

    <div class="summary-grid">
        <article class="summary-card"><span>Horas previstas</span><strong id="reportPlanned">0h</strong></article>
        <article class="summary-card"><span>Horas registradas</span><strong id="reportWorked">0h</strong></article>
        <article class="summary-card"><span>Saldo acumulado</span><strong id="reportBalance">0h</strong></article>
    </div>

    <div class="panel report-panel">
        <h2 id="summaryMonthLabel">Relatório mensal</h2>
        <p id="summaryMonthDescription">Consulte o histórico diário e o balanço de horas do mês selecionado.</p>
        <button class="primary-btn" id="exportBtn">
            <i class="fa-regular fa-file-pdf"></i> Exportar relatório
        </button>
    </div>

    <div class="panel report-detail-panel">
        <div class="section-heading">
            <h2>Histórico diário de ponto</h2>
        </div>
        <div class="report-table-wrap">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Tipo</th>
                        <th>Entrada</th>
                        <th>Saída</th>
                        <th class="numeric">Previstas</th>
                        <th class="numeric">Registadas</th>
                        <th class="numeric">Saldo</th>
                    </tr>
                </thead>
                <tbody id="reportHistoryBody"></tbody>
            </table>
        </div>
        <p class="report-footnote" id="reportFootnote"></p>
    </div>
</section>

</main>

<nav class="bottom-nav" aria-label="Navegação principal">
    <button class="nav-item active" data-page="homePage"><i class="fa-regular fa-calendar-days"></i><span>Início</span></button>
    <button class="nav-item" data-page="pointsPage"><i class="fa-regular fa-clock"></i><span>Pontos</span></button>
    <button class="nav-item" data-page="absencePage"><i class="fa-solid fa-umbrella-beach"></i><span>Ausências</span></button>
    <button class="nav-item" data-page="summaryPage"><i class="fa-solid fa-chart-simple"></i><span>Resumo</span></button>
</nav>
</div>

<button class="floating-punch" id="floatingPunch" aria-label="Registrar ponto">
    <i class="fa-solid fa-play"></i>
</button>

<!-- EDIÇÃO DE HORÁRIO REAL -->
<div class="modal-backdrop" id="punchEditBackdrop">
    <form class="modal" id="punchEditForm" role="dialog" aria-modal="true" aria-labelledby="punchEditTitle">
        <div class="modal-heading">
            <div><span class="eyebrow">REGISTRO DE PONTO</span><h2 id="punchEditTitle">Editar horário</h2></div>
        </div>
        <p id="punchEditDate"></p>
        <label>Horário<input type="time" id="punchEditTime" required step="60"></label>
        <p id="punchEditError" role="alert" hidden></p>
        <div class="modal-actions">
            <button type="button" class="secondary-btn" id="cancelPunchEdit">Cancelar</button>
            <button type="submit" class="primary-btn" id="savePunchEdit">Salvar horário</button>
        </div>
    </form>
</div>

<!-- MODAL EDITAR DIA -->
<div class="modal-backdrop" id="modalBackdrop">
    <form class="modal" id="dayForm">
        <div class="modal-heading">
            <div><span class="eyebrow">PERSONALIZAR DIA</span><h2 id="modalTitle">Editar dia</h2></div>
            <button type="button" class="icon-btn" id="closeModal"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <input type="hidden" id="formDate">

        <label>Tipo de dia
            <select id="dayType"></select>
        </label>

        <div class="form-row">
            <label>Entrada prevista<input type="time" id="plannedIn" value="09:00"></label>
            <label>Saída prevista<input type="time" id="plannedOut" value="17:30"></label>
        </div>

        <label>Observações
            <textarea id="dayNote" rows="3" placeholder="Adicione uma observação..."></textarea>
        </label>

        <div class="modal-actions">
            <button type="button" class="secondary-btn" id="cancelModal">Cancelar</button>
            <button type="submit" class="primary-btn">Salvar alterações</button>
        </div>
    </form>
</div>

<!-- MODAL PERÍODO NORMAL -->
<div class="modal-backdrop" id="periodBackdrop">
    <div class="modal">
        <div class="modal-heading">
            <div><span class="eyebrow">NOVA AUSÊNCIA</span><h2 id="periodTitle">Selecionar período</h2></div>
            <button type="button" class="icon-btn" id="closePeriod"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <p class="period-intro">Clique no primeiro dia para definir o início e depois no segundo dia para definir o fim do período.</p>

        <div class="period-selection">
            <div class="period-date"><span>INÍCIO</span><strong id="periodStartLabel">Não selecionado</strong></div>
            <div class="period-date"><span>FIM</span><strong id="periodEndLabel">Não selecionado</strong></div>
        </div>

        <div class="period-calendar-head">
            <button type="button" id="periodPrev"><i class="fa-solid fa-chevron-left"></i></button>
            <strong id="periodMonthTitle"></strong>
            <button type="button" id="periodNext"><i class="fa-solid fa-chevron-right"></i></button>
        </div>

        <div class="period-grid" id="periodCalendar"></div>
        <p class="period-hint" id="periodHint">Selecione a data inicial.</p>

        <div class="modal-actions">
            <button type="button" class="secondary-btn" id="resetPeriod">Reiniciar</button>
            <button type="button" class="secondary-btn" id="cancelPeriod">Cancelar</button>
            <button type="button" class="primary-btn" id="savePeriod" disabled>Aplicar período</button>
        </div>
    </div>
</div>

<!-- MODAL RECORRÊNCIA -->
<div class="modal-backdrop" id="recurringBackdrop">
    <form class="modal" id="recurringForm">
        <div class="modal-heading">
            <div><span class="eyebrow">AUSÊNCIA RECORRENTE</span><h2>Repetir dias</h2></div>
            <button type="button" class="icon-btn" id="closeRecurring"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <p class="period-intro">Escolha o tipo de ausência, o período e os dias da semana em que ela deve ser aplicada.</p>

        <label>Tipo de ausência
            <select id="recurringType"></select>
        </label>

        <div class="form-row">
            <label>Data inicial<input type="date" id="recurringStart" required></label>
            <label>Data final<input type="date" id="recurringEnd" required></label>
        </div>

        <label>Dias da semana</label>
        <div class="quick-days">
            <button type="button" id="weekendPreset">Fim de semana</button>
            <button type="button" id="weekdaysPreset">Segunda a sexta</button>
            <button type="button" id="clearWeekdays">Limpar seleção</button>
        </div>

        <div class="weekday-options" id="weekdayOptions">
            <label class="weekday-option"><input type="checkbox" value="1"> Segunda</label>
            <label class="weekday-option"><input type="checkbox" value="2"> Terça</label>
            <label class="weekday-option"><input type="checkbox" value="3"> Quarta</label>
            <label class="weekday-option"><input type="checkbox" value="4"> Quinta</label>
            <label class="weekday-option"><input type="checkbox" value="5"> Sexta</label>
            <label class="weekday-option"><input type="checkbox" value="6"> Sábado</label>
            <label class="weekday-option"><input type="checkbox" value="0"> Domingo</label>
        </div>

        <p class="period-hint" id="recurringHint">Selecione um intervalo e pelo menos um dia da semana.</p>

        <div class="modal-actions">
            <button type="button" class="secondary-btn" id="cancelRecurring">Cancelar</button>
            <button type="submit" class="primary-btn">Aplicar recorrência</button>
        </div>
    </form>
</div>

<div class="toast" id="toast"></div>

<script src="assets/js/app.js?v=2"></script>
<script>
if ('serviceWorker' in navigator) {

    window.addEventListener('load', () => {

        navigator.serviceWorker.register('/service-worker.js')
            .then(registration => {
                console.log('Alendário PWA registrado!', registration.scope);
            })
            .catch(error => {
                console.error('Erro ao registrar PWA:', error);
            });

    });

}
</script>
</body>
</html>
