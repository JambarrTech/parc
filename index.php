<?php
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'gestionnaire') {
    header("Location: ../index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suivi en Direct - FleetTracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; overflow-x: hidden; }
        
        /* SIDEBAR STYLE COPIÉ SUR VOTRE MAQUETTE (FOND SOMBRE) */
        .sidebar { 
            background-color: #0b0f19; /* Fond ultra-sombre premium */
            min-height: 100vh; 
            position: fixed; 
            width: 280px; 
            z-index: 1000; 
            transition: all 0.3s ease; 
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.15);
        }
        .main-content { margin-left: 280px; width: calc(100% - 280px); transition: all 0.3s ease; }
        
        /* En-tête de la Sidebar */
        .brand-logo { width: 44px; height: 44px; background-color: #2563eb; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; color: white; }
        .brand-title { color: #ffffff; font-weight: 700; font-size: 19px; line-height: 1.2; }
        .brand-subtitle { color: #64748b; font-size: 11px; font-weight: 600; letter-spacing: 0.5px; text-transform: uppercase; }
        
        /* Liens de navigation du menu (Style Image uploadée) */
        .nav-pills .nav-link { 
            color: #94a3b8; 
            font-weight: 500; 
            padding: 14px 20px; 
            border-radius: 14px; /* Coins arrondis selon l'image */
            transition: all 0.2s ease; 
            margin-bottom: 8px; 
            display: flex;
            align-items: center;
            font-size: 15px;
        }
        .nav-pills .nav-link i { font-size: 18px; margin-right: 15px; }
        
        /* Effet au survol (Hover) */
        .nav-pills .nav-link:hover { 
            background-color: rgba(255, 255, 255, 0.05); 
            color: #ffffff; 
        }
        
        /* Élément Sélectionné / Actif (Style Bleu Lumineux de l'image) */
        .nav-pills .nav-link.active { 
            background-color: #2563eb !important; 
            color: #ffffff !important; 
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.3); 
            font-weight: 600;
        }

        /* Menu de déconnexion calé en bas */
        .logout-link { color: #f87171 !important; border: 1px solid rgba(248, 113, 113, 0.2); border-radius: 14px; transition: all 0.2s; }
        .logout-link:hover { background-color: rgba(248, 113, 113, 0.1) !important; color: #f87171 !important; }
        
        /* Header Mobile Adaptatif */
        .mobile-header { display: none; background-color: #0b0f19; padding: 12px 20px; position: fixed; width: 100%; top: 0; z-index: 1030; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .mobile-header .btn-toggle { background: rgba(255,255,255,0.08); border: none; color: white; border-radius: 8px; padding: 6px 12px; }
        
        /* UX Cards des Capteurs */
        .card-sensor { border: none; border-radius: 16px; background: #ffffff; transition: transform 0.2s, box-shadow 0.2s; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .card-sensor:hover { transform: translateY(-3px); box-shadow: 0 12px 20px -5px rgba(0, 0, 0, 0.08); }
        .icon-shape { width: 48px; height: 48px; background-color: #f1f5f9; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 24px; }
        
        /* Carte interactive Claire */
        .map-container { background: #ffffff; padding: 16px; border-radius: 20px; box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.05); border: 1px solid #e2e8f0; }
        #map { height: 520px; width: 100%; border-radius: 12px; border: 1px solid #cbd5e1; z-index: 1; }
        
        /* Marqueur GPS de l'appareil IoT */
        .custom-vehicle-icon { display: flex; align-items: center; justify-content: center; }
        .pulse-marker { width: 20px; height: 20px; border-radius: 50%; border: 3px solid #ffffff; box-shadow: 0 0 10px rgba(0, 0, 0, 0.2); transition: all 0.4s ease; }

        /* RESPONSIVE LOGIC POUR MOBILE/TABLETTE */
        @media (max-width: 991.98px) {
            .sidebar { transform: translateX(-100%); position: fixed; height: 100% !important; min-height: 100% !important; }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; width: 100%; padding-top: 80px !important; }
            .mobile-header { display: flex; align-items: center; justify-content: space-between; }
            #map { height: 420px; }
        }
    </style>
</head>
<body>

<header class="mobile-header">
    <div class="d-flex align-items-center gap-3">
        <button class="btn-toggle" id="mobile-toggle">
            <i class="bi bi-list fs-3"></i>
        </button>
        <span class="fw-bold text-white fs-5">FleetTracker</span>
    </div>
    <span class="badge bg-success bg-opacity-20 text-success rounded-pill fw-semibold py-2 px-3 small">● En Direct</span>
</header>

<div class="container-fluid p-0 d-flex">
    
    <nav class="sidebar p-4 d-flex flex-column justify-content-between" id="sidebarMenu">
        <div>
            <div class="d-flex align-items-center gap-3 mb-4">
                <div class="brand-logo">
                    <i class="bi bi-geo-alt-fill"></i>
                </div>
                <div>
                    <div class="brand-title">FleetTracker</div>
                    <div class="brand-subtitle">Suivi GPS IoT</div>
                </div>
                <button class="btn d-lg-none text-white ms-auto" id="mobile-close"><i class="bi bi-x-lg fs-5"></i></button>
            </div>
            
            <hr style="border-color: rgba(255,255,255,0.1); margin-bottom: 25px;">
            
            <ul class="nav nav-pills flex-column">
                <li class="nav-item">
                    <a href="#" class="nav-link active"><i class="bi bi-grid-1x2-fill"></i>Tableau de bord</a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link"><i class="bi bi-map"></i>Carte en direct</a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link"><i class="bi bi-truck"></i>Véhicules</a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link"><i class="bi bi-bell"></i>Alertes</a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link"><i class="bi bi-arrow-left-right"></i>Historique trajets</a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link"><i class="bi bi-wrench"></i>Maintenance</a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link"><i class="bi bi-shield-check"></i>Zones géo</a>
                </li>
            </ul>
        </div>
        
        <div>
            <div class="mb-3 ps-2" style="font-size: 13px; color: #64748b;">
                <i class="bi bi-person me-2"></i><?= htmlspecialchars($_SESSION['user_name']) ?>
            </div>
            <a href="../logout.php" class="nav-link logout-link p-3 text-center d-block fw-medium">
                <i class="bi bi-box-arrow-left me-2"></i>Déconnexion
            </a>
        </div>
    </nav>

    <main class="main-content p-4">
        
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-4">
            <div>
                <h2 class="fw-bold text-dark m-0" style="letter-spacing: -0.5px;">Supervision Globale</h2>
                <p class="text-muted small m-0">Analyse cartographique et télémétrie IoT en temps réel</p>
            </div>
            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-10 px-3 py-2 rounded-pill fw-semibold d-none d-lg-inline-block">
                ● FLUX ALWAYSDATA CONNECTÉ
            </span>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-12 col-md-4">
                <div class="card card-sensor p-3 border-start border-primary border-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-uppercase text-muted fw-bold small" style="font-size: 11px;">Vitesse</small>
                            <h3 class="fw-bold mt-1 text-dark m-0" id="valeur-vitesse" style="font-family: 'JetBrains Mono', monospace;">-- km/h</h3>
                        </div>
                        <div class="icon-shape text-primary"><i class="bi bi-speedometer2"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card card-sensor p-3 border-start border-warning border-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-uppercase text-muted fw-bold small" style="font-size: 11px;">Température</small>
                            <h3 class="fw-bold mt-1 text-dark m-0" id="valeur-temp" style="font-family: 'JetBrains Mono', monospace;">-- °C</h3>
                        </div>
                        <div class="icon-shape text-warning"><i class="bi bi-thermometer-half"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card card-sensor p-3 border-start border-info border-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-uppercase text-muted fw-bold small" style="font-size: 11px;">Carburant</small>
                            <h3 class="fw-bold mt-1 text-dark m-0" id="valeur-carburant" style="font-family: 'JetBrains Mono', monospace;">-- %</h3>
                        </div>
                        <div class="icon-shape text-info"><i class="bi bi-fuel-pump"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="map-container">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-primary fw-semibold small text-uppercase" style="letter-spacing: 0.5px; font-size: 12px;">
                            <i class="bi bi-globe-americas me-1"></i> Position GPS active du Terminal
                        </span>
                        <span class="badge bg-light text-secondary border py-2 px-3" id="derniere-maj" style="font-family: 'JetBrains Mono', monospace; font-size: 11px;">
                            SYNC: --:--:--
                        </span>
                    </div>
                    <div id="map"></div>
                </div>
            </div>
        </div>
        
    </main>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    // Événements d'activation et de masquage de la Sidebar en mode mobile
    const sidebar = document.getElementById('sidebarMenu');
    const mobileToggle = document.getElementById('mobile-toggle');
    const mobileClose = document.getElementById('mobile-close');

    mobileToggle.addEventListener('click', () => sidebar.classList.add('active'));
    mobileClose.addEventListener('click', () => sidebar.classList.remove('active'));

    document.addEventListener('click', (e) => {
        if (window.innerWidth < 992 && !sidebar.contains(e.target) && !mobileToggle.contains(e.target)) {
            sidebar.classList.remove('active');
        }
    });

    // Moteur Leaflet Map
    const map = L.map('map', {
        center: [14.6937, -16.4522],
        zoom: 14,
        zoomControl: false
    });
    L.control.zoom({ position: 'bottomright' }).addTo(map);

    // Fond de carte clair épuré (Positron)
    L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
        attribution: '©OpenStreetMap, ©CartoDB',
        maxZoom: 20
    }).addTo(map);

    const CustomVehicleIcon = L.divIcon({
        className: 'custom-vehicle-icon',
        html: `<div id="live-pulse" class="pulse-marker" style="background-color: #ef4444; box-shadow: 0 0 10px #ef4444;"></div>`,
        iconSize: [20, 20],
        iconAnchor: [10, 10]
    });

    let vehiculeMarker = L.marker([14.6937, -16.4522], { icon: CustomVehicleIcon }).addTo(map);
    
    let traceRoute = L.polyline([], {
        color: '#2563eb',
        weight: 5,
        opacity: 0.8,
        smoothFactor: 1
    }).addTo(map);

    let ancienLat = null, ancienLng = null;

    function actualiserDonneesIoT() {
        fetch('get_latest_position.php')
            .then(response => response.json())
            .then(data => {
                if (data.error) return;

                const lat = parseFloat(data.latitude);
                const lng = parseFloat(data.longitude);
                const vitesse = parseInt(data.vitesse);
                const temp = data.capteur_temp;
                const carburant = data.capteur_carburant;
                const heureComplete = data.date_heure;

                const heureExtrait = heureComplete.includes(' ') ? heureComplete.split(' ')[1] : heureComplete;

                document.getElementById('valeur-vitesse').innerText = vitesse + " km/h";
                document.getElementById('valeur-temp').innerText = temp + " °C";
                document.getElementById('valeur-carburant').innerText = carburant + " %";
                document.getElementById('derniere-maj').innerText = "SYNC: " + heureExtrait;

                const coordonneesCourantes = new L.LatLng(lat, lng);

                if (lat !== ancienLat || lng !== ancienLng) {
                    vehiculeMarker.setLatLng(coordonneesCourantes);
                    traceRoute.addLatLng(coordonneesCourantes);
                    map.panTo(coordonneesCourantes);

                    ancienLat = lat;
                    ancienLng = lng;
                }

                const balisePulse = document.getElementById('live-pulse');
                if (balisePulse) {
                    if (vitesse > 0) {
                        balisePulse.style.backgroundColor = '#10b981'; 
                        balisePulse.style.boxShadow = '0 0 12px #10b981';
                    } else {
                        balisePulse.style.backgroundColor = '#ef4444'; 
                        balisePulse.style.boxShadow = '0 0 12px #ef4444';
                    }
                }

                vehiculeMarker.bindTooltip(`
                    <div style="font-family: 'Inter', sans-serif; padding: 2px;">
                        <strong>Véhicule Suivi</strong><br>
                        Vitesse : ${vitesse} km/h
                    </div>
                `, { direction: 'top', offset: [0, -5] });
            })
            .catch(error => console.error("Erreur d'actualisation de la télémétrie :", error));
    }

    setInterval(actualiserDonneesIoT, 2500);
    actualiserDonneesIoT();
</script>

</body>
</html>