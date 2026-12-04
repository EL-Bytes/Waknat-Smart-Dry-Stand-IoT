/**
 * Waknat Smart Dry Stand Dashboard - JavaScript
 * Handles real-time updates, charts, controls, and interactivity
 */

// ========================================
// Configuration
// ========================================
const CONFIG = {
    refreshInterval: 5000, // 5 seconds
    chartPoints: 2880, // Allow up to 24 hours of data (assuming ~30s interval)
    perPage: 10,
    apiBase: 'api/'
};

// ========================================
// State Management
// ========================================
let state = {
    currentPage: 1,
    totalPages: 1,
    totalRecords: 0,
    allData: [],
    filteredData: [],
    charts: {},
    chartPeriods: { temp: '1h', hum: '1h' },
    allSensorData: [],
    refreshTimer: null,
    isLoading: false
};

// ========================================
// Quick Tips Array
// ========================================
const quickTips = [
    "Dry clothes between 10AM-2PM for best results",
    "Humidity below 60% is ideal for drying",
    "Turn clothes inside out to prevent fading",
    "Space clothes apart for faster drying",
    "Check weather forecast before hanging clothes",
    "Synthetic fabrics dry faster than cotton",
    "Wind helps clothes dry 40% faster",
    "Avoid drying in direct sun for colored clothes"
];

// ========================================
// Initialize Dashboard
// ========================================
document.addEventListener('DOMContentLoaded', function () {
    initCharts();
    loadDashboardData();
    startAutoRefresh();
    setupEventListeners();
    setupServoControls();


    setupTimeFilters();
    setRandomTip();
});



// ========================================
// Event Listeners Setup
// ========================================
function setupEventListeners() {
    // Mobile menu toggle
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mobileNavOverlay = document.getElementById('mobileNavOverlay');

    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', () => {
            mobileNavOverlay.classList.toggle('active');
            const icon = mobileMenuBtn.querySelector('i');
            icon.className = mobileNavOverlay.classList.contains('active')
                ? 'fa-solid fa-xmark'
                : 'fa-solid fa-bars';
        });
    }

    if (mobileNavOverlay) {
        mobileNavOverlay.addEventListener('click', (e) => {
            if (e.target === mobileNavOverlay) {
                closeMobileMenu();
            }
        });
    }

    // Refresh button
    const refreshBtn = document.getElementById('refreshBtn');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', () => loadDashboardData());
    }

    // Search input
    const searchInput = document.getElementById('tableSearch');
    if (searchInput) {
        searchInput.addEventListener('input', debounce(handleSearch, 300));
    }

    // Pagination
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.page-btn');
        if (btn && !btn.disabled) {
            e.preventDefault();
            e.stopPropagation();
            const page = btn.dataset.page;
            if (page === 'prev') {
                goToPage(state.currentPage - 1);
            } else if (page === 'next') {
                goToPage(state.currentPage + 1);
            } else {
                goToPage(parseInt(page));
            }
        }
    });

    // Time filter buttons
    document.querySelectorAll('.time-filter-btn').forEach(btn => {
        btn.addEventListener('click', async function () {
            const container = this.closest('.time-filters');
            const chartCard = this.closest('.chart-card');
            const period = this.dataset.period;

            // Update active state
            container.querySelectorAll('.time-filter-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');

            // Determine which chart and update period
            const isTemp = chartCard.querySelector('#tempChart') !== null;
            if (isTemp) {
                state.chartPeriods.temp = period;
            } else {
                state.chartPeriods.hum = period;
            }

            // Convert period to hours for API
            const hours = period === '1h' ? 1 : (period === '6h' ? 6 : 24);

            // Fetch new data from API with time filter
            try {
                const response = await fetchJSON(CONFIG.apiBase + 'get_sensor_data.php?hours=' + hours);
                if (response.data) {
                    updateSingleChart(isTemp ? 'temp' : 'hum', response.data);
                }
            } catch (err) {
                console.error('Error loading chart data:', err);
            }
        });
    });
}

// Update a single chart with new data
function updateSingleChart(chartType, data) {
    if (!data || data.length === 0) return;

    // Reverse for chronological order and limit points
    const sortedData = [...data].reverse().slice(-CONFIG.chartPoints);
    const labels = sortedData.map(d => formatChartTime(d.created_at));

    if (chartType === 'temp' && state.charts.temp) {
        const temps = sortedData.map(d => d.temperature);
        state.charts.temp.data.labels = labels;
        state.charts.temp.data.datasets[0].data = temps;
        state.charts.temp.update('none');
    } else if (chartType === 'hum' && state.charts.hum) {
        const hums = sortedData.map(d => d.humidity);
        state.charts.hum.data.labels = labels;
        state.charts.hum.data.datasets[0].data = hums;
        state.charts.hum.update('none');
    }
}

function closeMobileMenu() {
    const overlay = document.getElementById('mobileNavOverlay');
    const btn = document.getElementById('mobileMenuBtn');
    if (overlay) overlay.classList.remove('active');
    if (btn) btn.querySelector('i').className = 'fa-solid fa-bars';
}

// ========================================
// Auto Refresh
// ========================================
function startAutoRefresh() {
    if (state.refreshTimer) {
        clearInterval(state.refreshTimer);
    }
    state.refreshTimer = setInterval(loadDashboardData, CONFIG.refreshInterval);
}

// ========================================
// Data Loading
// ========================================
async function loadDashboardData() {
    if (state.isLoading) return;

    state.isLoading = true;
    const refreshBtn = document.getElementById('refreshBtn');
    if (refreshBtn) refreshBtn.classList.add('loading');

    try {
        const [statusData, sensorData, predictions, summaryData] = await Promise.all([
            fetchJSON(CONFIG.apiBase + 'get_latest_status.php'),
            fetchJSON(CONFIG.apiBase + 'get_sensor_data.php?hours=24'), // Fetch last 24h
            fetchJSON(CONFIG.apiBase + 'get_tomorrow_prediction.php'),
            fetchJSON(CONFIG.apiBase + 'get_today_summary.php')
        ]);

        updateStatusCards(statusData);
        updateCharts(sensorData.data);
        updatePredictions(predictions);
        updateSummary(summaryData);
        updateDataTable(sensorData.data);
        updateLastUpdate();

    } catch (error) {
        console.error('Error loading dashboard data:', error);
    } finally {
        state.isLoading = false;
        if (refreshBtn) refreshBtn.classList.remove('loading');
    }
}

async function fetchJSON(url) {
    const response = await fetch(url);
    if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
    return response.json();
}

// ========================================
// Status Cards Update
// ========================================
function updateStatusCards(data) {
    if (!data) return;

    // Temperature
    const tempValue = document.getElementById('tempValue');
    if (tempValue) {
        tempValue.innerHTML = `${data.temperature}<span class="stat-unit">°C</span>`;
    }

    // Temperature trend
    const tempTrend = document.getElementById('tempTrend');
    if (tempTrend && data.temp_trend !== undefined) {
        updateTrendBadge(tempTrend, data.temp_trend);
    }

    // Temperature progress (based on optimal range 25-35°C)
    const tempProgress = document.getElementById('tempProgress');
    const tempPotential = document.getElementById('tempPotential');
    if (tempProgress && tempPotential) {
        const temp = data.temperature;
        let potential = 0;
        if (temp >= 25 && temp <= 35) {
            potential = 100 - Math.abs(30 - temp) * 10;
        } else if (temp > 35) {
            potential = Math.max(0, 100 - (temp - 35) * 15);
        } else {
            potential = Math.max(0, temp * 4);
        }
        potential = Math.round(Math.min(100, Math.max(0, potential)));
        tempProgress.style.width = potential + '%';
        tempPotential.textContent = potential + '%';
    }

    // Humidity
    const humValue = document.getElementById('humValue');
    if (humValue) {
        humValue.innerHTML = `${data.humidity}<span class="stat-unit">%</span>`;
    }

    // Humidity trend
    const humTrend = document.getElementById('humTrend');
    if (humTrend && data.hum_trend !== undefined) {
        updateTrendBadge(humTrend, data.hum_trend, true);
    }

    // Humidity progress
    const humProgress = document.getElementById('humProgress');
    const humLevel = document.getElementById('humLevel');
    if (humProgress && humLevel) {
        humProgress.style.width = data.humidity + '%';
        humLevel.textContent = data.humidity + '%';
    }

    // Weather Status
    const weatherStatus = document.getElementById('weatherStatus');
    const weatherDesc = document.getElementById('weatherDesc');
    if (weatherStatus) {
        const isDry = data.rain_status === 0 || data.rain_status === 'Dry';
        const icon = isDry ? 'fa-sun' : 'fa-cloud-rain';
        const text = isDry ? 'Sunny' : 'Rainy';
        weatherStatus.innerHTML = `<i class="fa-solid ${icon}" style="margin-right: 0.5rem;"></i>${text}`;

        if (weatherDesc) {
            weatherDesc.textContent = isDry
                ? 'Great conditions for drying clothes'
                : 'Consider bringing clothes inside';
        }
    }

    // Stand Status
    const standStatus = document.getElementById('standStatus');
    const standIcon = document.getElementById('standIcon');
    const standSubtext = document.getElementById('standSubtext');
    if (standStatus && standIcon) {
        const isOpen = data.stand_status === 'OPEN';
        standStatus.textContent = data.stand_status || '--';
        standStatus.className = 'status-value ' + (isOpen ? 'open' : 'closed');
        standIcon.className = 'status-icon ' + (isOpen ? 'open' : 'closed');
        standIcon.innerHTML = isOpen
            ? '<i class="fa-solid fa-door-open"></i>'
            : '<i class="fa-solid fa-door-closed"></i>';
        if (standSubtext) {
            standSubtext.textContent = isOpen ? 'Clothes are drying' : 'Stand is retracted';
        }
    }

    // Alert Status
    const alertStatus = document.getElementById('alertStatus');
    const alertIcon = document.getElementById('alertIcon');
    const alertSubtext = document.getElementById('alertSubtext');
    if (alertStatus && alertIcon) {
        const isMuted = data.buzzer_muted;
        alertStatus.textContent = isMuted ? 'MUTED' : 'ON';
        alertIcon.className = 'status-icon ' + (isMuted ? 'alert-off' : 'alert-on');
        alertIcon.innerHTML = isMuted
            ? '<i class="fa-solid fa-bell-slash"></i>'
            : '<i class="fa-solid fa-bell"></i>';
        if (alertSubtext) {
            alertSubtext.textContent = isMuted ? 'Notifications disabled' : 'Notifications enabled';
        }
    }

    // Duration
    const durationValue = document.getElementById('durationValue');
    const durationSubtext = document.getElementById('durationSubtext');
    if (durationValue && data.stand_duration_formatted) {
        durationValue.textContent = data.stand_duration_formatted;
    }
    if (durationSubtext && data.last_change_time) {
        durationSubtext.textContent = 'Since ' + formatTime(data.last_change_time);
    }

    // ESP32 Status Badge
    const esp32Badge = document.getElementById('esp32Badge');
    if (esp32Badge) {
        const isOnline = data.esp32_online;
        esp32Badge.className = 'esp32-badge' + (isOnline ? '' : ' offline');
        esp32Badge.innerHTML = `
            <span class="status-dot"></span>
            <span>ESP32 ${isOnline ? 'Online' : 'Offline'}</span>
        `;
    }

    // Sync Navbar Servo Control Buttons
    // Use pending command if available, otherwise actual status
    const servoState = data.servo_command ? data.servo_command : data.stand_status;
    syncServoButtons(servoState === 'OPEN');

    // Sync Navbar Buzzer Control Buttons
    syncBuzzerButtons(!data.buzzer_muted);
}

// ========================================
// Sync Navbar Control Buttons
// ========================================

function syncServoButtons(state) {
    const openBtns = ['navServoOpen', 'mainServoOpen', 'mobileServoOpen'];
    const closeBtns = ['navServoClose', 'mainServoClose', 'mobileServoClose'];
    const autoBtns = ['mainServoAuto'];

    // Reset all
    [...openBtns, ...closeBtns, ...autoBtns].forEach(id => {
        const btn = document.getElementById(id);
        if (btn) btn.classList.remove('active');
    });

    if (state === 'AUTO') {
        autoBtns.forEach(id => {
            const btn = document.getElementById(id);
            if (btn) btn.classList.add('active');
        });
    } else if (state === true || state === 'OPEN') {
        openBtns.forEach(id => {
            const btn = document.getElementById(id);
            if (btn) btn.classList.add('active');
        });
    } else {
        closeBtns.forEach(id => {
            const btn = document.getElementById(id);
            if (btn) btn.classList.add('active');
        });
    }
    // Status text update...
    const standControlStatus = document.getElementById('standControlStatus');
    if (standControlStatus) {
        if (state === 'AUTO') standControlStatus.textContent = 'Stand is in Auto mode';
        else standControlStatus.textContent = (state === true || state === 'OPEN') ? 'Stand is open' : 'Stand is closed';
    }
}

function syncBuzzerButtons(isOn) {
    // Desktop navbar buttons
    const navBuzzerOn = document.getElementById('navBuzzerOn');
    const navBuzzerOff = document.getElementById('navBuzzerOff');

    // Main control card buttons
    const mainBuzzerOn = document.getElementById('mainBuzzerOn');
    const mainBuzzerOff = document.getElementById('mainBuzzerOff');

    // Mobile menu buttons
    const mobileBuzzerOn = document.getElementById('mobileBuzzerOn');
    const mobileBuzzerOff = document.getElementById('mobileBuzzerOff');

    // Update desktop navbar buttons
    if (navBuzzerOn && navBuzzerOff) {
        if (isOn) {
            navBuzzerOn.classList.add('active');
            navBuzzerOff.classList.remove('active');
        } else {
            navBuzzerOn.classList.remove('active');
            navBuzzerOff.classList.add('active');
        }
    }

    // Update main control card buttons
    if (mainBuzzerOn && mainBuzzerOff) {
        if (isOn) {
            mainBuzzerOn.classList.add('active');
            mainBuzzerOff.classList.remove('active');
        } else {
            mainBuzzerOn.classList.remove('active');
            mainBuzzerOff.classList.add('active');
        }
    }

    // Update control status text
    const alertControlStatus = document.getElementById('alertControlStatus');
    if (alertControlStatus) {
        alertControlStatus.textContent = isOn ? 'Buzzer sound on' : 'Buzzer muted';
    }

    // Update mobile buttons
    if (mobileBuzzerOn && mobileBuzzerOff) {
        if (isOn) {
            mobileBuzzerOn.style.background = '#F7941D';
            mobileBuzzerOn.style.color = 'white';
            mobileBuzzerOff.style.background = '#E2E8F0';
            mobileBuzzerOff.style.color = '#64748B';
        } else {
            mobileBuzzerOn.style.background = '#E2E8F0';
            mobileBuzzerOn.style.color = '#64748B';
            mobileBuzzerOff.style.background = '#64748B';
            mobileBuzzerOff.style.color = 'white';
        }
    }
}

function updateTrendBadge(element, trend, invertColors = false) {
    let icon, text, className;

    if (trend > 0.5) {
        icon = 'fa-arrow-up';
        text = `+${trend.toFixed(1)}`;
        className = invertColors ? 'down' : 'up';
    } else if (trend < -0.5) {
        icon = 'fa-arrow-down';
        text = `${trend.toFixed(1)}`;
        className = invertColors ? 'up' : 'down';
    } else {
        icon = 'fa-minus';
        text = 'Stable';
        className = '';
    }

    element.className = 'stat-trend ' + className;
    element.innerHTML = `<i class="fa-solid ${icon}"></i> ${text}`;
}

// ========================================
// Summary Update
// ========================================
function updateSummary(data) {
    if (!data) return;

    const todayReadings = document.getElementById('todayReadings');
    const avgTemp = document.getElementById('avgTemp');
    const avgHumidity = document.getElementById('avgHumidity');
    const standChanges = document.getElementById('standChanges');
    const bestDryingTime = document.getElementById('bestDryingTime');

    if (todayReadings) todayReadings.textContent = data.today_readings || '0';
    if (avgTemp) avgTemp.textContent = (data.avg_temperature || '--') + '°C';
    if (avgHumidity) avgHumidity.textContent = (data.avg_humidity || '--') + '%';
    if (standChanges) standChanges.textContent = data.stand_changes || '0';
    if (bestDryingTime) bestDryingTime.textContent = data.best_drying_time || '10AM-2PM';
}

// ========================================
// Predictions Update
// ========================================
function updatePredictions(data) {
    if (!data) return;

    // Helper to add confidence color class
    function setConfidenceClass(element, confidence) {
        if (!element) return;
        element.classList.remove('high', 'medium', 'low');
        const conf = parseInt(confidence) || 0;
        if (conf >= 70) {
            element.classList.add('high');
        } else if (conf >= 40) {
            element.classList.add('medium');
        } else {
            element.classList.add('low');
        }
    }

    // Temperature prediction
    const predTemp = document.getElementById('predTemp');
    const predTempRange = document.getElementById('predTempRange');
    const predTempConf = document.getElementById('predTempConf');
    if (predTemp) predTemp.textContent = (data.predicted_temp_avg || '--') + '°C';
    if (predTempRange) predTempRange.textContent = `Range: ${data.predicted_temp_min || '--'}°C to ${data.predicted_temp_max || '--'}°C`;
    if (predTempConf) {
        const conf = Math.round(parseFloat(data.temp_confidence) || 0);
        predTempConf.textContent = conf + '% confidence';
        setConfidenceClass(predTempConf.closest('.insight-confidence'), conf);
    }

    // Humidity prediction
    const predHum = document.getElementById('predHum');
    const predHumRange = document.getElementById('predHumRange');
    const predHumConf = document.getElementById('predHumConf');
    if (predHum) predHum.textContent = (data.predicted_humidity_avg || '--') + '%';
    if (predHumRange) predHumRange.textContent = `Range: ${data.predicted_humidity_min || '--'}% to ${data.predicted_humidity_max || '--'}%`;
    if (predHumConf) {
        const conf = Math.round(parseFloat(data.humidity_confidence) || 0);
        predHumConf.textContent = conf + '% confidence';
        setConfidenceClass(predHumConf.closest('.insight-confidence'), conf);
    }

    // Weather prediction
    const predWeather = document.getElementById('predWeather');
    const predWeatherDesc = document.getElementById('predWeatherDesc');
    const predWeatherConf = document.getElementById('predWeatherConf');
    if (predWeather) predWeather.textContent = data.predicted_weather || '--';
    if (predWeatherDesc) predWeatherDesc.textContent = data.weather_description || 'Based on historical data';
    if (predWeatherConf) {
        const conf = Math.round(parseFloat(data.weather_confidence) || 0);
        predWeatherConf.textContent = conf + '% confidence';
        setConfidenceClass(predWeatherConf.closest('.insight-confidence'), conf);
    }

    // Drying recommendation
    const predRecommend = document.getElementById('predRecommend');
    const predRecommendDesc = document.getElementById('predRecommendDesc');
    const predDryingScore = document.getElementById('predDryingScore');
    if (predRecommend) predRecommend.textContent = data.drying_recommendation || '--';
    if (predRecommendDesc) predRecommendDesc.textContent = data.recommendation_reason || 'Based on predicted conditions';
    if (predDryingScore) predDryingScore.textContent = (data.drying_score || '--') + '/10 Drying Score';
}

// ========================================
// Charts
// ========================================
function initCharts() {
    const chartOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false }
        },
        scales: {
            x: {
                display: true,
                grid: { display: false },
                ticks: {
                    font: { size: 10 },
                    color: '#94A3B8',
                    maxTicksLimit: 6
                }
            },
            y: {
                display: true,
                grid: {
                    color: '#F1F5F9',
                    drawBorder: false
                },
                ticks: {
                    font: { size: 10 },
                    color: '#94A3B8'
                }
            }
        },
        elements: {
            line: { tension: 0.4 },
            point: { radius: 0, hoverRadius: 4 }
        }
    };

    // Temperature Chart
    const tempCtx = document.getElementById('tempChart')?.getContext('2d');
    if (tempCtx) {
        state.charts.temp = new Chart(tempCtx, {
            type: 'line',
            data: {
                labels: [],
                datasets: [{
                    label: 'Temperature',
                    data: [],
                    borderColor: '#F7941D',
                    backgroundColor: 'rgba(247, 148, 29, 0.1)',
                    fill: true,
                    borderWidth: 2
                }]
            },
            options: chartOptions
        });
    }

    // Humidity Chart
    const humCtx = document.getElementById('humChart')?.getContext('2d');
    if (humCtx) {
        state.charts.hum = new Chart(humCtx, {
            type: 'line',
            data: {
                labels: [],
                datasets: [{
                    label: 'Humidity',
                    data: [],
                    borderColor: '#4DABF7',
                    backgroundColor: 'rgba(77, 171, 247, 0.1)',
                    fill: true,
                    borderWidth: 2
                }]
            },
            options: chartOptions
        });
    }
}

// Time Filter Buttons
document.addEventListener('click', (e) => {
    if (e.target.classList.contains('time-filter-btn')) {
        const btn = e.target;
        const period = btn.dataset.period;
        const chartType = btn.dataset.chart;

        // Update active state
        const parent = btn.parentElement;
        parent.querySelectorAll('.time-filter-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');

        // Update state and refresh
        state.chartPeriods[chartType] = period;
        updateCharts(state.allSensorData);
    }
});

function updateCharts(data) {
    if (!data || data.length === 0) return;

    // Store all sensor data (newest first)
    state.allSensorData = data;

    // Helper to filter and sort data for a chart
    const getChartData = (period) => {
        const now = new Date();
        const periodMs = {
            '1h': 60 * 60 * 1000,
            '6h': 6 * 60 * 60 * 1000,
            '24h': 24 * 60 * 60 * 1000
        }[period] || 24 * 60 * 60 * 1000;

        return data.filter(d => {
            const time = new Date(d.created_at);
            return (now - time) <= periodMs;
        }).reverse(); // Chronological order
    };

    // Update Temperature Chart
    if (state.charts.temp) {
        const tempData = getChartData(state.chartPeriods.temp);
        state.charts.temp.data.labels = tempData.map(d => formatChartTime(d.created_at));
        state.charts.temp.data.datasets[0].data = tempData.map(d => d.temperature);
        state.charts.temp.update('none');
    }

    // Update Humidity Chart
    if (state.charts.hum) {
        const humData = getChartData(state.chartPeriods.hum);
        state.charts.hum.data.labels = humData.map(d => formatChartTime(d.created_at));
        state.charts.hum.data.datasets[0].data = humData.map(d => d.humidity);
        state.charts.hum.update('none');
    }
}

// ========================================
// Data Table
// ========================================
function updateDataTable(data) {
    state.allData = data || [];
    state.filteredData = [...state.allData];
    state.totalRecords = state.filteredData.length;
    state.totalPages = Math.ceil(state.totalRecords / CONFIG.perPage);
    // Preserve current page, but clamp to valid range
    if (state.currentPage > state.totalPages) {
        state.currentPage = Math.max(1, state.totalPages);
    }
    renderTable();
}

function renderTable() {
    const tableBody = document.getElementById('tableBody');
    if (!tableBody) return;

    const start = (state.currentPage - 1) * CONFIG.perPage;
    const end = start + CONFIG.perPage;
    const pageData = state.filteredData.slice(start, end);

    if (pageData.length === 0) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="6" class="loading-row">No data available</td>
            </tr>
        `;
    } else {
        tableBody.innerHTML = pageData.map(row => `
            <tr>
                <td>${row.id}</td>
                <td>${row.temperature}°C</td>
                <td>${row.humidity}%</td>
                <td>
                    <span class="table-badge ${row.rain_status === 0 ? 'dry' : 'rain'}">
                        <i class="fa-solid ${row.rain_status === 0 ? 'fa-sun' : 'fa-cloud-rain'}"></i>
                        ${row.rain_status === 0 ? 'Dry' : 'Rain'}
                    </span>
                </td>
                <td>
                    <span class="table-badge ${row.stand_status === 'OPEN' ? 'open' : 'closed'}">
                        <i class="fa-solid ${row.stand_status === 'OPEN' ? 'fa-door-open' : 'fa-door-closed'}"></i>
                        ${row.stand_status || 'CLOSE'}
                    </span>
                </td>
                <td>${formatDate(row.created_at)}</td>
            </tr>
        `).join('');
    }

    updatePagination();
}

function updatePagination() {
    const paginationInfo = document.getElementById('paginationInfo');
    const paginationControls = document.getElementById('paginationControls');

    const start = state.totalRecords === 0 ? 0 : (state.currentPage - 1) * CONFIG.perPage + 1;
    const end = Math.min(state.currentPage * CONFIG.perPage, state.totalRecords);

    if (paginationInfo) {
        paginationInfo.textContent = `Showing ${start} to ${end} of ${state.totalRecords} entries`;
    }

    if (paginationControls) {
        let html = `
            <button class="page-btn" data-page="prev" ${state.currentPage <= 1 ? 'disabled' : ''}>
                <i class="fa-solid fa-chevron-left"></i> Prev
            </button>
        `;

        for (let i = 1; i <= Math.min(state.totalPages, 5); i++) {
            html += `<button class="page-btn ${i === state.currentPage ? 'active' : ''}" data-page="${i}">${i}</button>`;
        }

        html += `
            <button class="page-btn" data-page="next" ${state.currentPage >= state.totalPages ? 'disabled' : ''}>
                Next <i class="fa-solid fa-chevron-right"></i>
            </button>
        `;

        paginationControls.innerHTML = html;
    }
}

function goToPage(page) {
    if (page < 1 || page > state.totalPages) return;
    state.currentPage = page;
    renderTable();
}

function handleSearch(e) {
    const query = e.target.value.toLowerCase();

    if (!query) {
        state.filteredData = [...state.allData];
    } else {
        state.filteredData = state.allData.filter(row =>
            String(row.id).includes(query) ||
            String(row.temperature).includes(query) ||
            String(row.humidity).includes(query) ||
            row.stand_status.toLowerCase().includes(query)
        );
    }

    state.totalRecords = state.filteredData.length;
    state.totalPages = Math.ceil(state.totalRecords / CONFIG.perPage);
    state.currentPage = 1;
    renderTable();
}

// ========================================
// Servo Control
// ========================================
function toggleServo(status) {
    // Update UI immediately using sync helper
    if (status === 'AUTO') { syncServoButtons('AUTO'); } else { syncServoButtons(status === 'OPEN'); }

    // Send to backend
    fetch('api/toggle_servo.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'status=' + status
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                console.log('Servo updated:', data.status);
                loadDashboardData(); // Refresh to show new status
            }
        })
        .catch(err => console.error('Error:', err));
}

// ========================================
// Buzzer Control
// ========================================
function setBuzzer(buzzerState) {
    // Update UI immediately using sync helper
    syncBuzzerButtons(buzzerState === 1);

    // Send to backend
    const formData = new FormData();
    formData.append('status', buzzerState);

    fetch('api/set_buzzer.php', {
        method: 'POST',
        body: formData
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                console.log('Buzzer updated:', buzzerState);
                loadDashboardData();
            }
        })
        .catch(err => console.error('Error:', err));
}

// ========================================
// Utility Functions
// ========================================
function updateLastUpdate() {
    const lastUpdateEl = document.getElementById('lastUpdate');
    if (lastUpdateEl) {
        const now = new Date();
        // Note: live-dot is a separate sibling span in HTML, not inside lastUpdate
        lastUpdateEl.textContent = `Live • Updated ${now.toLocaleTimeString()}`;
    }
}

function formatDate(dateStr) {
    if (!dateStr) return '--';
    const date = new Date(dateStr);
    return date.toLocaleString('en-US', {
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function formatTime(dateStr) {
    if (!dateStr) return '--';
    const date = new Date(dateStr);
    return date.toLocaleTimeString('en-US', {
        hour: '2-digit',
        minute: '2-digit'
    });
}

function formatChartTime(dateStr) {
    if (!dateStr) return '';
    const date = new Date(dateStr);
    return date.toLocaleTimeString('en-US', {
        hour: '2-digit',
        minute: '2-digit'
    });
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function setRandomTip() {
    const tipEl = document.getElementById('quickTip');
    if (tipEl) {
        const randomTip = quickTips[Math.floor(Math.random() * quickTips.length)];
        tipEl.textContent = randomTip;
    }
}

// Change tip every 30 seconds
setInterval(setRandomTip, 30000);

if (btnTest) {
    btnTest.addEventListener('click', async () => {
        try {
            const originalHTML = btnTest.innerHTML;
            btnTest.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
            btnTest.disabled = true;

            if (res.success) {
                btnTest.innerHTML = '<i class="fa-solid fa-check"></i>';
                setTimeout(() => {
                    btnTest.innerHTML = originalHTML;
                    btnTest.disabled = false;
                }, 1000);
            } else {
                console.error('Failed to trigger sound');
                btnTest.innerHTML = originalHTML;
                btnTest.disabled = false;
            }
        } catch (err) {
            console.error(err);
            btnTest.innerHTML = '<i class="fa-solid fa-exclamation-triangle"></i>';
            btnTest.disabled = false;
        }
    });
}

