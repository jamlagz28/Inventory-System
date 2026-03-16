```php
<?php
session_start();
require_once 'includes/config.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$conn = getDBConnection();
$user = null;
$statuses = ['Active' => 0, 'Terminated' => 0, 'Revoked' => 0, 'Denied' => 0];
$month_labels = [];
$month_data = array_fill(0, 12, 0);
$barangay_labels = [];
$barangay_data = [];
$barangay_map = [];
$search_results = [];
$search_query = '';
$clients = [];
$error_messages = [];
$success_messages = [];

// Get user info
try {
    $stmt = $conn->prepare("SELECT username,email,role FROM users WHERE id=?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
} catch (Exception $e) {
    $error_messages[] = handleDatabaseError($e->getMessage());
}

// Status counts
$result = safeQuery($conn, "SELECT status, COUNT(*) AS total FROM clients GROUP BY status");
if (is_string($result)) {
    $error_messages[] = $result;
} elseif ($result) {
    while ($row = $result->fetch_assoc()) {
        if (isset($statuses[$row['status']])) {
            $statuses[$row['status']] = (int)$row['total'];
        }
    }
    $result->free();
}

$active = $statuses['Active'];
$terminated = $statuses['Terminated'];
$revoked = $statuses['Revoked'];
$denied = $statuses['Denied'];

// Monthly data
$currentYear = date('Y');
for ($m = 1; $m <= 12; $m++) {
    $month_labels[] = date('F', mktime(0, 0, 0, $m, 10));
}

$result = safeQuery($conn, "SELECT MONTH(start_date) AS m, COUNT(*) AS total FROM clients WHERE YEAR(start_date) = ? GROUP BY m", [$currentYear], "i");
if (is_string($result)) {
    $error_messages[] = $result;
} elseif ($result) {
    while ($row = $result->fetch_assoc()) {
        $idx = (int)$row['m'] - 1;
        if ($idx >= 0 && $idx < 12) {
            $month_data[$idx] = (int)$row['total'];
        }
    }
    $result->free();
}

// Barangay data
$result = safeQuery($conn, "SELECT address, COUNT(*) AS total FROM clients GROUP BY address ORDER BY total DESC");
if (is_string($result)) {
    $error_messages[] = $result;
} elseif ($result) {
    while ($row = $result->fetch_assoc()) {
        $barangay_labels[] = $row['address'];
        $barangay_data[] = (int)$row['total'];
        $barangay_map[] = [
            'barangay' => $row['address'],
            'total' => (int)$row['total'],
        ];
    }
    $result->free();
}

// Search
if (isset($_GET['search']) && trim($_GET['search']) !== '') {
    $search_query = trim($_GET['search']);
    $result = safeQuery($conn, "SELECT id, case_number, first_name, last_name, middle_name, status, supervision_type, assigned_officer, address FROM clients WHERE case_number LIKE ? OR CONCAT(first_name, ' ', last_name) LIKE ? ORDER BY last_name", ['%' . $search_query . '%', '%' . $search_query . '%'], "ss");
    if (is_string($result)) {
        $error_messages[] = $result;
    } elseif ($result) {
        $search_results = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();
    }
}

// Client list
$result = safeQuery($conn, "SELECT * FROM clients ORDER BY last_name ASC");
if (is_string($result)) {
    $error_messages[] = $result;
} elseif ($result) {
    $clients = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard - Parole and Probation System</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://maps.googleapis.com/maps/api/js?key=YOUR_GOOGLE_MAPS_API_KEY"></script>

<style>

body {
    background: #f2f4f8;
    color: #2c3e50;
}

.navbar-brand {
    font-weight: 700;
    letter-spacing: -0.5px;
}

.dashboard-sidebar {
    background: #ffffff;
    border-radius: 18px;
    padding: 1.25rem;
    box-shadow: 0 14px 30px rgba(0, 0, 0, 0.06);
    border: 1px solid rgba(0, 0, 0, 0.05);
}

.dashboard-sidebar h5 {
    font-size: 1.05rem;
    margin-bottom: 1rem;
}

.dashboard-sidebar .nav-link {
    padding: 0.45rem 0;
    color: #4a5568;
    font-weight: 500;
}

.dashboard-sidebar .nav-link:hover {
    color: #0d6efd;
}

.dashboard-sidebar .nav-link.active {
    color: #0d6efd;
    font-weight: 600;
}

.dashboard-card {
    text-align: center;
    padding: 22px;
    border-radius: 14px;
    background: #ffffff;
    box-shadow: 0 14px 28px rgba(0, 0, 0, 0.05);
    border: 1px solid rgba(0, 0, 0, 0.05);
}

.card-title {
    margin-bottom: 0.5rem;
}

.chart-card {
    border-radius: 12px;
    background: #ffffff;
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.05);
    padding: 1rem;
}

#map {
    height: 340px;
    border-radius: 14px;
    border: 1px solid rgba(0, 0, 0, 0.06);
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.05);
}

.table-responsive {
    background: #ffffff;
    border-radius: 14px;
    padding: 1rem;
    box-shadow: 0 14px 28px rgba(0, 0, 0, 0.06);
    border: 1px solid rgba(0, 0, 0, 0.05);
}

@media (max-width: 991px) {
    .dashboard-sidebar {
        margin-bottom: 1.5rem;
    }
}

</style>

</head>

<body>

<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="#">Parole & Probation Dashboard</a>
        <div class="d-flex align-items-center">
            <span class="me-3">Hello, <strong><?php echo htmlspecialchars($user['username']); ?></strong></span>
            <a class="btn btn-outline-secondary btn-sm" href="logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-lg-3">
            <aside class="dashboard-sidebar">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="mb-0">Quick Actions</h5>
                    <a class="btn btn-sm btn-outline-secondary" href="dashboard.php" title="Refresh"><i class="fas fa-sync-alt"></i></a>
                </div>

                <div class="d-grid gap-2 mb-4">
                    <a class="btn btn-primary btn-sm" href="clients.php"><i class="fas fa-users me-2"></i>View Clients</a>
                    <a class="btn btn-success btn-sm" href="client.php"><i class="fas fa-user-plus me-2"></i>Add Client</a>
                    <a class="btn btn-info btn-sm" href="dashboard.php?search="><i class="fas fa-search me-2"></i>Search Records</a>
                </div>

                <h6 class="text-muted">Status Summary</h6>
                <ul class="list-unstyled mb-0">
                    <li class="d-flex justify-content-between align-items-center py-1">
                        <span><i class="fas fa-circle text-success me-2" style="font-size:.7rem"></i>Active</span>
                        <span class="badge bg-success"><?php echo $active; ?></span>
                    </li>
                    <li class="d-flex justify-content-between align-items-center py-1">
                        <span><i class="fas fa-circle text-secondary me-2" style="font-size:.7rem"></i>Terminated</span>
                        <span class="badge bg-secondary"><?php echo $terminated; ?></span>
                    </li>
                    <li class="d-flex justify-content-between align-items-center py-1">
                        <span><i class="fas fa-circle text-danger me-2" style="font-size:.7rem"></i>Revoked</span>
                        <span class="badge bg-danger"><?php echo $revoked; ?></span>
                    </li>
                    <li class="d-flex justify-content-between align-items-center py-1">
                        <span><i class="fas fa-circle text-warning me-2" style="font-size:.7rem"></i>Denied</span>
                        <span class="badge bg-warning text-dark"><?php echo $denied; ?></span>
                    </li>
                </ul>
            </aside>
        </div>

        <div class="col-lg-9">
            <?php if (!empty($error_messages)): ?>
                <div class="alert alert-danger">
                    <h6>Errors occurred:</h6>
                    <ul class="mb-0">
                        <?php foreach ($error_messages as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-start mb-4">
                <div>
                    <h2 class="mb-1">Dashboard</h2>
                    <p class="text-muted mb-0">A quick overview of clients and investigation activity.</p>
                </div>
                <div class="text-end">
                    <div class="text-muted">Signed in as <strong><?php echo htmlspecialchars($user['username'] ?? 'Unknown'); ?></strong></div>
                    <a class="btn btn-outline-secondary btn-sm mt-2" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-sm-6 col-xl-3">
                    <div class="dashboard-card">
                        <h6 class="card-title text-uppercase text-muted">Active Cases</h6>
                        <h2 class="text-success mb-1"><?php echo $active; ?></h2>
                        <small class="text-muted">Currently under supervision</small>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="dashboard-card">
                        <h6 class="card-title text-uppercase text-muted">Terminated</h6>
                        <h2 class="text-secondary mb-1"><?php echo $terminated; ?></h2>
                        <small class="text-muted">Cases closed this year</small>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="dashboard-card">
                        <h6 class="card-title text-uppercase text-muted">Revoked</h6>
                        <h2 class="text-danger mb-1"><?php echo $revoked; ?></h2>
                        <small class="text-muted">Cases with revoked supervision</small>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="dashboard-card">
                        <h6 class="card-title text-uppercase text-muted">Denied</h6>
                        <h2 class="text-warning mb-1"><?php echo $denied; ?></h2>
                        <small class="text-muted">Denied applications</small>
                    </div>
                </div>
            </div>

            <div class="row g-4 mt-1">
                <div class="col-lg-4">
                    <div class="chart-card">
                        <h6 class="mb-3 text-muted">Status Breakdown</h6>
                        <canvas id="caseChart" height="200"></canvas>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="chart-card">
                        <h6 class="mb-3 text-muted">Monthly Intake (<?php echo $currentYear; ?>)</h6>
                        <canvas id="monthChart" height="200"></canvas>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="chart-card">
                        <h6 class="mb-3 text-muted">Clients per Barangay</h6>
                        <canvas id="barangayChart" height="200"></canvas>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mt-5">
                <h3 class="mb-3 mb-md-0">Clients List</h3>
                <div class="d-flex gap-2">
                    <form class="d-flex" method="get" action="dashboard.php">
                        <input name="search" class="form-control me-2" type="search" placeholder="Search by name or case #" value="<?php echo htmlspecialchars($search_query); ?>">
                        <button class="btn btn-primary" type="submit">Search</button>
                    </form>
                    <button id="exportCsvBtn" class="btn btn-success">Export CSV</button>
                </div>
            </div>

            <div class="table-responsive mt-3">
                <table class="table table-hover table-sm" id="clientsTable">
                    <thead class="table-light">
                        <tr>
                            <th>Case #</th>
                            <th>Name</th>
                            <th>Status</th>
                            <th>Officer</th>
                            <th>Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $rows = !empty($search_results) ? $search_results : $clients;
                        if (empty($rows)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted">No clients found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $c): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($c['case_number']); ?></td>
                                    <td><?php echo htmlspecialchars($c['first_name'] . ' ' . $c['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($c['status']); ?></td>
                                    <td><?php echo htmlspecialchars($c['assigned_officer']); ?></td>
                                    <td><?php echo htmlspecialchars($c['address']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="mt-5">
                <h3>Clients per Barangay Map</h3>
                <div id="map"></div>
            </div>
        </div>
    </div>
</div>

<script>
/* CASE CHART */
new Chart(document.getElementById('caseChart'), {
    type: 'doughnut',
    data: {
        labels: ['Active', 'Terminated', 'Revoked', 'Denied'],
        datasets: [{
            data: [
                <?php echo $active; ?>,
                <?php echo $terminated; ?>,
                <?php echo $revoked; ?>,
                <?php echo $denied; ?>
            ],
            backgroundColor: ['#198754', '#6c757d', '#dc3545', '#ffc107']
        }]
    },
    options: {
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

/* MONTH CHART */
new Chart(document.getElementById('monthChart'), {
    type: 'line',
    data: {
        labels: <?php echo json_encode($month_labels); ?>,
        datasets: [{
            label: 'Clients',
            data: <?php echo json_encode($month_data); ?>,
            borderColor: '#0d6efd',
            backgroundColor: 'rgba(13, 110, 253, 0.2)',
            fill: true,
            tension: 0.25
        }]
    },
    options: {
        scales: {
            y: { beginAtZero: true }
        }
    }
});

/* BARANGAY CHART */
new Chart(document.getElementById('barangayChart'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($barangay_labels); ?>,
        datasets: [{
            label: 'Clients',
            data: <?php echo json_encode($barangay_data); ?>,
            backgroundColor: '#ffc107'
        }]
    },
    options: {
        indexAxis: 'y',
        scales: {
            x: { beginAtZero: true }
        },
        plugins: {
            legend: { display: false }
        }
    }
});

/* GOOGLE MAP */
function initMap() {
    const map = new google.maps.Map(document.getElementById('map'), {
        zoom: 12,
        center: { lat: 8.4542, lng: 124.6319 }
    });

    const barangays = <?php echo json_encode($barangay_map); ?>;

    barangays.forEach(b => {
        new google.maps.Marker({
            position: {
                lat: 8.4542 + Math.random() * 0.02,
                lng: 124.6319 + Math.random() * 0.02
            },
            map: map,
            title: b.barangay + ' (' + b.total + ')'
        });
    });
}

window.onload = function () {
    if (typeof google !== 'undefined' && google.maps) {
        initMap();
    }
};

/* EXPORT CSV */
function downloadCSV(filename, rows) {
    const processRow = (row) => {
        return row.map(cell => {
            const cellStr = cell === null || cell === undefined ? '' : cell.toString();
            if (cellStr.search(/"|,|\n/) >= 0) {
                return '"' + cellStr.replace(/"/g, '""') + '"';
            }
            return cellStr;
        }).join(',');
    };

    const csvContent = rows.map(processRow).join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename;
    link.style.display = 'none';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

document.getElementById('exportCsvBtn')?.addEventListener('click', () => {
    const rows = [];
    document.querySelectorAll('#clientsTable tr').forEach(tr => {
        const cols = Array.from(tr.querySelectorAll('th, td')).map(cell => cell.innerText.trim());
        rows.push(cols);
    });
    downloadCSV('clients.csv', rows);
});
</script>

</body>
</html>


<!-- CLIENT TABLE -->

<div class="d-flex justify-content-between mb-2">

<h3>Clients List</h3>

<button id="exportCsvBtn" class="btn btn-success">
Export CSV
</button>

</div>

<table class="table table-bordered" id="clientsTable">

<thead>

<tr>
<th>Case #</th>
<th>Name</th>
<th>Status</th>
<th>Officer</th>
<th>Address</th>
</tr>

</thead>

<tbody>

<?php foreach($clients as $c){ ?>

<tr>

<td><?php echo $c['case_number'] ?></td>

<td>
<?php echo $c['first_name'].' '.$c['last_name'] ?>
</td>

<td><?php echo $c['status'] ?></td>

<td><?php echo $c['assigned_officer'] ?></td>

<td><?php echo $c['address'] ?></td>

</tr>

<?php } ?>

</tbody>

</table>


<!-- GOOGLE MAP -->

<div class="mt-5">

<h3>Clients per Barangay Map</h3>

<div id="map"></div>

</div>

</div>



<script>

/* CASE CHART */

new Chart(document.getElementById('caseChart'),{

type:'bar',

data:{
labels:['Active','Terminated','Revoked','Denied'],
datasets:[{
data:[
<?php echo $active ?>,
<?php echo $terminated ?>,
<?php echo $revoked ?>,
<?php echo $denied ?>
],
backgroundColor:['green','gray','red','orange']
}]
},

options:{plugins:{legend:{display:false}}}

});


/* MONTH CHART */

new Chart(document.getElementById('monthChart'),{

type:'line',

data:{
labels:<?php echo json_encode($month_labels) ?>,
datasets:[{
data:<?php echo json_encode($month_data) ?>,
borderColor:'#007bff',
fill:false
}]
}

});


/* BARANGAY CHART */

new Chart(document.getElementById('barangayChart'),{

type:'bar',

data:{
labels:<?php echo json_encode($barangay_labels) ?>,
datasets:[{
data:<?php echo json_encode($barangay_data) ?>,
backgroundColor:'#ffc107'
}]
}

});


/* GOOGLE MAP */

function initMap(){

const map=new google.maps.Map(document.getElementById("map"),{

zoom:12,
center:{lat:8.4542,lng:124.6319}

});

const barangays=<?php echo json_encode($barangay_map) ?>;

barangays.forEach(b=>{

new google.maps.Marker({

position:{
lat:8.4542 + Math.random()*0.02,
lng:124.6319 + Math.random()*0.02
},

map:map,
title:b.barangay+' ('+b.total+')'

});

});

}

window.onload=initMap;


/* EXPORT CSV */

document.getElementById("exportCsvBtn").onclick=function(){

let rows=document.querySelectorAll("#clientsTable tr");

let csv=[];

rows.forEach(row=>{

let cols=row.querySelectorAll("td,th");

let data=[];

cols.forEach(col=>data.push(col.innerText));

csv.push(data.join(","));

});

let blob=new Blob([csv.join("\n")]);

let a=document.createElement("a");

a.href=URL.createObjectURL(blob);

a.download="clients.csv";

a.click();

}

</script>

</body>
</html>
```
