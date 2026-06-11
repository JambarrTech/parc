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
        
        /* Sidebar Design pour Écrans PC */
        .sidebar { background-color: #ffffff; min-height: 100vh; border-right: 1px solid #e2e8f0; position: fixed; width: 260px; z-index: 1000; transition: all 0.3s; }
        .main-content { margin-left: 260px; width: calc(100% - 260px); transition: all 0.3s; }
        
        /* Menu de navigation Mobile (Masqué par défaut sur PC) */
        .mobile-header { display: none; background-color: #ffffff; border-bottom: 1px solid #e2e8f0; padding: 10px 20px; position: fixed; width: 100%; top: 0; z-index: 1030; }
        
        /* Liens de navigation stylisés */
        .nav-pills .nav-link { color: #64748b; font-weight: 500; padding: 12px 15px; border-radius: 10px; transition: all 0.2s; margin-bottom: 5px; }
        .nav-pills .nav-link:hover { background-color: #f1f5f9; color: #0f172a; }
        .nav-pills .nav-link.active { background-color: #2563eb; color: #ffffff; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2); }
        
        /* UX Cards des Capteurs */
        .card-sensor { border: none; border-radius: 16px; background: #ffffff; transition: transform 0.2s, box-shadow 0.2s; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .card-sensor:hover { transform: translateY(-3px); box-shadow: 0 12px 20px -5px rgba(0, 0, 0, 0.08); }
        .icon-shape { width: 48px; height: 48px; background-color: #f1f5f9; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 24px; }
        
        /* Conteneur de la Carte Épurée */
        .map-container { background: #ffffff; padding: 16px; border-radius: 20px; box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.05); border: 1px solid #e2e8f0; }
        #map { height: 500px; width: 100%; border-radius: 12px; border: 1px solid #cbd5e1; z-index: 1; }
        
        /* Marqueur IoT dynamique */
        .custom-vehicle-icon { display: flex; align-items: center; justify-content: center; }
        .pulse-marker { width: 20px; height: 20px; border-radius: 50%; border: 3px solid #ffffff; box-shadow: 0 0 10px rgba(0, 0, 0, 0.2); transition: all 0.4s ease; }

        /* RESPONSIVE DESIGN (Tablettes et Mobiles) */
        @media (max-width: 991.98px) {
            .sidebar { transform: translateX(-100%); position: fixed; height: 100% !important; min-height: 100% !important; }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; width: 100%; padding-top: 75px !important; }
            .mobile-header { display: flex; align-items: center; justify-content: space-between; }
            #map { height: 400px; }
        }
    </style>
</head>
<body>

<header class="mobile-header shadow-sm">
    <div class="d-flex align-items-center gap-2">
        <button class="btn btn-light border" id="mobile-toggle">
            <i class="bi bi-list fs-4"></i>
        </button>
        <span class="fw-bold text-dark m-0 fs-5">FleetTracker</span>
    </div>
    <span class="badge bg-success bg-opacity-10 text-success rounded-pill fw-semibold small">● Live</span>
</header>

<div class="container-fluid p-0 d-flex">
    
    <nav class="sidebar p-4 d-flex flex-column justify-content-between" id="sidebarMenu">
        <div>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold text-primary m-0" style="letter-spacing: -0.5px;"><i class="bi bi-radar me-2"></i>FleetTracker</h4>
                <button class="btn d-lg-none btn-light btn-sm" id="mobile-close"><i class="bi bi-x-lg"></i></button>
            </div>
            
            <div class="bg-light p-3 rounded-3 mb-4">
                <small class="text-muted d-block">Agent connecté :</small>
                <strong class="text-dark"><i class="bi bi-person-circle me-1"></i> <?= htmlspecialchars($_SESSION['user_name']) ?></strong>
            </div>
            
            <ul class="nav nav-pills flex-column">
                <li class="nav-item">
                    <a href="#" class="nav-link active py-2.5"><i class="bi bi-geo-alt-fill me-2"></i> Suivi en direct</a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link py-2.5"><i class="bi bi-truck me-2"></i> Gestion Véhicules</a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link py-2.5"><i class="bi bi-graph-up me-2"></i> Rapports Télémétrie</a>
                </li>
            </ul>
        </div>
        <div>
            <hr class="text-muted">
            <a href="../logout.php" class="btn btn-outline-danger w-100 py-2 fw-medium rounded-3"><i class="bi bi-box-arrow-left me-2"></i>Déconnexion</a>
        </div>
    </nav>

    <main class="main-content p-4">
        
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-4">
            <div>
                <h2 class="fw-bold text-dark m-0" style="letter-spacing: -0.5px;">Supervision Globale</h2>
                <p class="text-muted small m-0">Analyse cartographique et télémétrie IoT en temps réel</p>
            </div>
            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-10 px-3 py-2 rounded-pill fw-semibold d-none d-lg-inline-block">
                ● SYNC MATRICE IOT ACTIVE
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
                            <i class="bi bi-globe-americas me-1"></i> Position GPS du Terminal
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
    // --- GESTION DU MENU RESPONSIVE MOBILE (UX) ---
    const sidebar = document.getElementById('sidebarMenu');
    const mobileToggle = document.getElementById('mobile-toggle');
    const mobileClose = document.getElementById('mobile-close');

    mobileToggle.addEventListener('click', () => sidebar.classList.add('active'));
    mobileClose.addEventListener('click', () => sidebar.classList.remove('active'));

    // Fermer le menu au clic à l'extérieur sur mobile
    document.addEventListener('click', (e) => {
        if (window.innerWidth < 992 && !sidebar.contains(e.target) && !mobileToggle.contains(e.target)) {
            sidebar.classList.remove('active');
        }
    });

    // --- LOGIQUE CARTOGRAPHIQUE LEAFLET ---
    const map = L.map('map', {
        center: [14.6937, -16.4522],
        zoom: 14,
        zoomControl: false
    });
    L.control.zoom({ position: 'bottomright' }).addTo(map);

    // Fond de carte clair professionnel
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

    // --- REQUÊTAGE TELEMETRIE TEMPS REEL (AJAX/FETCH) ---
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

                // Mise à jour de l'affichage UX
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

                // Modification dynamique de la couleur du marqueur
                const balisePulse = document.getElementById('live-pulse');
                if (balisePulse) {
                    if (vitesse > 0) {
                        balisePulse.style.backgroundColor = '#10b981'; // Vert en mouvement
                        balisePulse.style.boxShadow = '0 0 12px #10b981';
                    } else {
                        balisePulse.style.backgroundColor = '#ef4444'; // Rouge à l'arrêt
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
            .catch(error => console.error("Erreur flux de données :", error));
    }

    // Intervalle synchrone de rafraîchissement (2.5 secondes)
    setInterval(actualiserDonneesIoT, 2500);
    actualiserDonneesIoT();
</script>

</body>
</html>