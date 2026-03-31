// ============================
// invest Investment Engine v1.0
// ============================

const CURRENCIES = {
    USD: { symbol: '$', locale: 'en-US' },
    BRL: { symbol: 'R$', locale: 'pt-BR' },
    EUR: { symbol: '€', locale: 'de-DE' },
    GBP: { symbol: '£', locale: 'en-GB' },
    MXN: { symbol: 'MX$', locale: 'es-MX' },
};

let currentCurrency = 'USD';
let growthChart = null;

// ---- CALCULADORA PRINCIPAL ----
function calculateGrowth(initialAmount, monthlyContrib, annualReturn, years) {
    const monthlyRate = annualReturn / 100 / 12;
    const totalMonths = years * 12;
    const yearlyData = [];
    let balance = parseFloat(initialAmount) || 0;
    let totalContributed = balance;

    for (let month = 1; month <= totalMonths; month++) {
        balance = (balance + monthlyContrib) * (1 + monthlyRate);
        totalContributed += monthlyContrib;
        if (month % 12 === 0) {
            yearlyData.push({
                year: month / 12,
                balance: Math.round(balance),
                contributed: Math.round(totalContributed),
                interest: Math.round(balance - totalContributed),
            });
        }
    }

    return {
        yearlyData,
        finalAmount: Math.round(balance),
        totalInvested: Math.round(totalContributed),
        totalInterest: Math.round(balance - totalContributed),
        multiplier: totalContributed > 0 ? (balance / totalContributed).toFixed(2) : '0',
    };
}

function formatMoney(amount, currency) {
    const cfg = CURRENCIES[currency] || CURRENCIES.USD;
    return new Intl.NumberFormat(cfg.locale, {
        style: 'currency', currency,
        minimumFractionDigits: 0, maximumFractionDigits: 0
    }).format(amount);
}

// ---- CHART ----
function initChart(yearlyData) {
    const ctx = document.getElementById('growthChart').getContext('2d');
    if (growthChart) growthChart.destroy();

    growthChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: yearlyData.map(d => `${d.year}a`),
            datasets: [
                {
                    label: 'Patrimonio',
                    data: yearlyData.map(d => d.balance),
                    borderColor: '#00FF85',
                    borderWidth: 2.5,
                    fill: true,
                    backgroundColor: (ctx) => {
                        const g = ctx.chart.ctx.createLinearGradient(0, 0, 0, 300);
                        g.addColorStop(0, 'rgba(0,255,133,0.25)');
                        g.addColorStop(1, 'rgba(0,255,133,0)');
                        return g;
                    },
                    tension: 0.4, pointRadius: 0,
                },
                {
                    label: 'Invertido',
                    data: yearlyData.map(d => d.contributed),
                    borderColor: '#52525b',
                    borderWidth: 1.5,
                    fill: false,
                    tension: 0.4, pointRadius: 0,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#141416',
                    borderColor: '#27272a',
                    borderWidth: 1,
                    titleColor: '#71717A',
                    bodyColor: '#E4E4E7',
                    callbacks: {
                        label: (item) => ` ${item.dataset.label}: ${formatMoney(item.raw, currentCurrency)}`
                    }
                }
            },
            scales: {
                x: {
                    grid: { color: 'rgba(255,255,255,0.04)' },
                    ticks: { color: '#71717A', font: { family: 'JetBrains Mono', size: 11 } },
                    border: { display: false }
                },
                y: {
                    grid: { color: 'rgba(255,255,255,0.04)' },
                    ticks: {
                        color: '#71717A',
                        font: { family: 'JetBrains Mono', size: 11 },
                        callback: v => v >= 1e6 ? `${(v/1e6).toFixed(1)}M` : v >= 1e3 ? `${(v/1e3).toFixed(0)}K` : v
                    },
                    border: { display: false }
                }
            }
        }
    });
}

// ---- UPDATE UI ----
function updateSimulator() {
    const initial = parseFloat(document.getElementById('initial').value) || 0;
    const monthly = parseFloat(document.getElementById('monthly').value) || 100;
    const rate    = parseFloat(document.getElementById('rate').value) || 8;
    const years   = parseInt(document.getElementById('years').value) || 10;
    currentCurrency = document.getElementById('currency').value;

    // Update display values
    document.getElementById('initial-val').textContent = formatMoney(initial, currentCurrency);
    document.getElementById('monthly-val').textContent = formatMoney(monthly, currentCurrency);
    document.getElementById('rate-val').textContent     = rate + '%';
    document.getElementById('years-val').textContent    = years + ' años';

    const results = calculateGrowth(initial, monthly, rate, years);

    document.getElementById('final-amount').textContent  = formatMoney(results.finalAmount, currentCurrency);
    document.getElementById('stat-invested').textContent = formatMoney(results.totalInvested, currentCurrency);
    document.getElementById('stat-interest').textContent = formatMoney(results.totalInterest, currentCurrency);
    document.getElementById('stat-mult').textContent     = results.multiplier + 'x';

    initChart(results.yearlyData);

    // Store for save
    window.lastResults = { ...results, currency: currentCurrency, initial, monthly, rate, years };
}

// ---- SAVE SIMULATION ----
function toggleSaveForm() {
    document.getElementById('save-section').classList.toggle('active');
}

async function saveSimulation() {
    const title   = document.getElementById('sim-title').value || 'Simulación';
    const results = window.lastResults;
    if (!results) return;

    const btn = document.getElementById('save-btn');
    btn.textContent = 'Guardando...';
    btn.disabled = true;

    const res = await fetch('save.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            title,
            initial_amount:       results.initial,
            monthly_contribution: results.monthly,
            annual_return:        results.rate,
            years:                results.years,
            currency:             results.currency,
            final_amount:         results.finalAmount,
            total_invested:       results.totalInvested,
            total_interest:       results.totalInterest,
        })
    });

    const data = await res.json();
    btn.textContent = 'Guardar';
    btn.disabled = false;

    if (data.success) {
        showToast('Simulación guardada exitosamente');
        document.getElementById('save-section').classList.remove('active');
        loadHistory();
    }
}

// ---- LOAD HISTORY ----
async function loadHistory() {
    const res = await fetch('history.php');
    const sims = await res.json();
    const tbody = document.getElementById('history-body');
    if (!tbody) return;

    if (!sims.length) {
        tbody.innerHTML = '<tr><td colspan="5" style="color:var(--muted);text-align:center;padding:20px">Sin simulaciones guardadas</td></tr>';
        return;
    }

    tbody.innerHTML = sims.map(s => `
        <tr>
            <td>${s.title}</td>
            <td>${s.years} años / ${s.annual_return}%</td>
            <td class="mono-val">${formatMoney(s.monthly_contribution, s.currency)}/mes</td>
            <td class="mono-val">${formatMoney(s.final_amount, s.currency)}</td>
            <td style="color:var(--muted);font-size:0.75rem">${new Date(s.created_at).toLocaleDateString()}</td>
        </tr>
    `).join('');
}

// ---- TOAST ----
function showToast(msg) {
    const toast = document.getElementById('toast');
    toast.textContent = msg;
    toast.classList.add('show');
    setTimeout(() => toast.classList.remove('show'), 3000);
}

// ---- INIT ----
document.addEventListener('DOMContentLoaded', () => {
    ['initial','monthly','rate','years','currency'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('input', updateSimulator);
    });
    updateSimulator();
    loadHistory();
});

