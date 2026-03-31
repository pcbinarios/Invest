<?php 
require 'config.php';
$db = getDB();
$rules = $db->query("SELECT * FROM investment_rules ORDER BY sort_order")->fetch_all(MYSQLI_ASSOC);
$db->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>INVEST — Arquitectura de Patrimonio</title>
    <meta name="description" content="Simulador de inversión con interés compuesto, reglas IF/THEN y diversificación global.">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<nav>
    <div class="logo">
        <div class="logo-icon"></div>
        INVEST
    </div>
    <div class="nav-links">
        <a href="#simulator">Simulador</a>
        <a href="#rules">Estrategia</a>
        <a href="#history">Historial</a>
        <a href="#premium" class="btn-primary">Guía Premium</a>
    </div>
</nav>

<!-- =================== HERO =================== -->
<div class="viewport">
<section class="hero">
    <div>
        <div class="hero-label">
            <div class="pulse-dot"></div>
            Arquitectura de Patrimonio
        </div>
        <h1>Construye un legado <span class="text-emerald">automáticamente.</span></h1>
        <p class="hero-sub">
            Lógica de inversión sofisticada para el arquitecto moderno de riqueza. 
            Simula, aprende y actúa con precisión.
        </p>
        <div class="cta-group">
            <a href="#simulator" class="btn-primary">Comenzar Simulación →</a>
            <a href="#rules" class="btn-outline">Ver Estrategia</a>
        </div>
    </div>

    <!-- SIMULADOR HERO MINI -->
    <div class="simulator-card" id="simulator">
        <p class="sim-title">Motor de Simulación</p>

        <div class="input-group">
            <label>Moneda
                <select id="currency" style="background:var(--surface);color:var(--text);border:1px solid var(--border);padding:4px 8px;font-family:var(--font-mono);font-size:0.8rem;border-radius:2px;">
                    <option value="USD">USD — Dólar</option>
                    <option value="BRL">BRL — Real</option>
                    <option value="EUR">EUR — Euro</option>
                    <option value="GBP">GBP — Libra</option>
                    <option value="MXN">MXN — Peso</option>
                </select>
            </label>
        </div>

        <div class="input-group">
            <label>Inversión inicial <span id="initial-val">$0</span></label>
            <input type="range" id="initial" min="0" max="100000" step="1000" value="5000">
        </div>

        <div class="input-group">
            <label>Aporte mensual <span id="monthly-val">$500</span></label>
            <input type="range" id="monthly" min="50" max="10000" step="50" value="500">
        </div>

        <div class="input-group">
            <label>Retorno anual esperado <span id="rate-val">8%</span></label>
            <input type="range" id="rate" min="1" max="20" step="0.5" value="8">
        </div>

        <div class="input-group">
            <label>Horizonte de inversión <span id="years-val">15 años</span></label>
            <input type="range" id="years" min="1" max="40" step="1" value="15">
        </div>

        <div class="chart-wrapper" style="height:240px">
            <canvas id="growthChart"></canvas>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="label">Patrimonio final</div>
                <div class="value accent mono" id="final-amount">—</div>
            </div>
            <div class="stat-card">
                <div class="label">Total invertido</div>
                <div class="value mono" id="stat-invested">—</div>
            </div>
            <div class="stat-card">
                <div class="label">Intereses ganados</div>
                <div class="value mono" id="stat-interest">—</div>
            </div>
            <div class="stat-card">
                <div class="label">Multiplicador</div>
                <div class="value mono" id="stat-mult">—</div>
            </div>
        </div>

        <div style="display:flex;gap:10px;margin-top:20px">
            <button class="btn-primary" onclick="toggleSaveForm()" style="flex:1">Guardar Simulación</button>
        </div>

        <div class="save-section" id="save-section">
            <div class="form-group">
                <label>Nombre de la simulación</label>
                <input type="text" id="sim-title" placeholder="Mi plan de inversión...">
            </div>
            <button class="btn-primary" id="save-btn" onclick="saveSimulation()" style="width:100%">Guardar</button>
        </div>
    </div>
</section>

<!-- =================== RULES =================== -->
<section id="rules">
    <p class="section-label">Motor de Decisiones</p>
    <h2>El Framework IF / THEN</h2>
    <p class="section-sub">Reglas automatizadas que transforman la volatilidad en oportunidad.</p>

    <div class="rules-grid">
        <?php foreach ($rules as $rule): ?>
        <div class="rule-card">
            <div class="rule-meta">
                <span class="rule-cat cat-<?= $rule['category'] ?>">
                    <?= ucfirst($rule['category']) ?>
                </span>
                <span class="mono" style="font-size:0.7rem;color:<?= $rule['impact_percentage'] >= 0 ? 'var(--emerald)' : '#f87171' ?>">
                    <?= $rule['impact_percentage'] >= 0 ? '+' : '' ?><?= $rule['impact_percentage'] ?>%
                </span>
            </div>
            <h4><?= htmlspecialchars($rule['name']) ?></h4>
            <div class="rule-if">
                <span class="tag-if">IF</span>
                <p><?= htmlspecialchars($rule['condition_text']) ?></p>
            </div>
            <div class="rule-then">
                <span class="tag-then">THEN</span>
                <p><?= htmlspecialchars($rule['action_text']) ?></p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- =================== HISTORY =================== -->
<section id="history">
    <p class="section-label">Tus Proyecciones</p>
    <h2>Historial de Simulaciones</h2>
    <p class="section-sub">Todas las simulaciones que has guardado.</p>

    <table class="history-table">
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Parámetros</th>
                <th>Aporte</th>
                <th>Patrimonio Final</th>
                <th>Fecha</th>
            </tr>
        </thead>
        <tbody id="history-body">
            <tr><td colspan="5" style="color:var(--muted);text-align:center;padding:20px">Cargando...</td></tr>
        </tbody>
    </table>
</section>

<!-- =================== PREMIUM =================== -->
<section id="premium">
    <div class="premium-cta">
        <p class="section-label">Guía Premium INVEST</p>
        <h2 style="max-width:600px;margin:0 auto 16px">
            La especificación técnica de tu <span class="text-emerald">vida financiera</span>
        </h2>
        <p style="color:var(--muted);max-width:500px;margin:0 auto 32px">
            Framework IF/THEN completo, portafolios modelo, plan de 12 meses y estrategia de diversificación global.
        </p>
        <a href="#" class="btn-primary" style="font-size:0.9rem;padding:16px 40px">
            Obtener Guía — $29 USD →
        </a>
        <p class="mono" style="color:var(--muted);font-size:0.75rem;margin-top:16px">
            PDF descargable · Acceso inmediato · Actualizaciones incluidas
        </p>
    </div>
</section>

</div><!-- /viewport -->

<footer>
    <div class="logo">
        <div class="logo-icon"></div>
        INVEST
    </div>
    <p>© <?= date('Y') ?> INVEST Finance. Las simulaciones son proyecciones, no garantías.</p>
</footer>

<div class="toast" id="toast"></div>

<script src="engine.js"></script>
</body>
</html>