    <style>
        /* Modern Dashboard Styles */
        body {
            font-family: 'Inter', sans-serif;
            background: #000000;
            min-height: 100vh;
            margin: 0;
            padding: 0;
        }

        .landing-body {
            background: #000000;
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        .landing-background {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            background: #000000;
        }

        .landing-background::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 50px 50px;
            z-index: -1;
        }

        .landing-background::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 50%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 255, 255, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 40% 80%, rgba(255, 255, 255, 0.08) 0%, transparent 50%);
            animation: float 20s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            33% { transform: translateY(-20px) rotate(1deg); }
            66% { transform: translateY(10px) rotate(-1deg); }
        }

        .grid-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                linear-gradient(rgba(255, 255, 255, 0.1) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: gridMove 20s linear infinite;
        }

        @keyframes gridMove {
            0% { transform: translate(0, 0); }
            100% { transform: translate(50px, 50px); }
        }

        /* Enhanced Navigation Styles */
        .navbar-modern {
            background: #000000 !important;
            border-bottom: 1px solid #333333 !important;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.5) !important;
        }

        /* Force dark navigation - override any other styles */
        .navbar-modern * {
            color: white !important;
        }

        .navbar-modern .navbar-brand-modern {
            color: white !important;
        }

        .navbar-modern .brand-text {
            color: white !important;
        }

        .navbar-modern .container-fluid {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            padding: 0 1rem;
        }

        .navbar-brand-modern {
            margin: 0;
            flex-shrink: 0;
            color: white;
            font-weight: 700;
            font-size: 1.5rem;
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
        }

        .navbar-brand-modern:hover {
            color: white;
            transform: scale(1.05);
        }

        .ctu-logo-nav {
            height: 40px;
            width: auto;
            margin-right: 12px;
        }

        .brand-text {
            color: white !important;
            font-weight: 800;
        }

        .navbar-toggler-modern {
            border: none;
            background: transparent;
            padding: 0.5rem;
        }

        .navbar-toggler-modern:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .hamburger-line {
            display: block;
            width: 25px;
            height: 3px;
            background: white;
            margin: 4px 0;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .navbar-toggler-modern[aria-expanded="true"] .hamburger-line:nth-child(1) {
            transform: rotate(45deg) translate(5px, 5px);
        }

        .navbar-toggler-modern[aria-expanded="true"] .hamburger-line:nth-child(2) {
            opacity: 0;
        }

        .navbar-toggler-modern[aria-expanded="true"] .hamburger-line:nth-child(3) {
            transform: rotate(-45deg) translate(7px, -6px);
        }

        .navbar-modern .navbar-nav {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            margin: 0;
        }

        .nav-link-modern {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 600;
            padding: 0.75rem 1rem !important;
            border-radius: 8px;
            transition: all 0.3s ease;
            position: relative;
            margin: 0 0.25rem;
        }

        /* Ensure all navigation links have consistent color */
        .navbar-nav .nav-link-modern {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        .navbar-nav .nav-link-modern i {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        /* Force color for specific navigation items */
        .navbar-nav .nav-item .nav-link-modern {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        .navbar-nav .nav-item .nav-link-modern i {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        /* Override any Bootstrap or other CSS */
        a.nav-link-modern {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        a.nav-link-modern i {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        .nav-link-modern:hover {
            color: white !important;
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
        }

        .navbar-nav .nav-link-modern:hover {
            color: white !important;
        }

        .navbar-nav .nav-link-modern:hover i {
            color: white !important;
        }

        .navbar-nav .nav-item .nav-link-modern:hover {
            color: white !important;
        }

        .navbar-nav .nav-item .nav-link-modern:hover i {
            color: white !important;
        }

        a.nav-link-modern:hover {
            color: white !important;
        }

        a.nav-link-modern:hover i {
            color: white !important;
        }

        .nav-link-modern.active {
            color: white !important;
            background: rgba(255, 255, 255, 0.15);
            font-weight: 700;
        }

        /* Notification Count Red Styling */
        .nav-link-modern .badge {
            background: #dc3545 !important;
            color: white !important;
            border: 1px solid #dc3545;
            font-weight: 600;
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 50px;
            animation: pulse-red 2s infinite;
        }

        .nav-link-modern:hover .badge {
            background: #ff4757 !important;
            border-color: #ff4757;
            transform: scale(1.1);
            transition: all 0.3s ease;
        }

        /* Verify Tutors Button Count Red Styling */
        .btn-modern-dashboard .badge {
            background: #dc3545 !important;
            color: white !important;
            border: 1px solid #dc3545;
            font-weight: 600;
            font-size: 0.8rem;
            padding: 0.3rem 0.6rem;
            border-radius: 50px;
            animation: pulse-red 2s infinite;
            margin-left: 0.5rem;
        }

        .btn-modern-dashboard:hover .badge {
            background: #ff4757 !important;
            border-color: #ff4757;
            transform: scale(1.1);
            transition: all 0.3s ease;
        }

        /* Red Pulse Animation */
        @keyframes pulse-red {
            0% {
                box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(220, 53, 69, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(220, 53, 69, 0);
            }
        }

        .dropdown-menu {
            background: #2d2d2d;
            border: 1px solid #444444;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.6);
            margin-top: 0.5rem;
        }

        .dropdown-header {
            background: #333333;
            color: white;
            font-weight: 600;
            border-radius: 8px 8px 0 0;
            margin: -1px -1px 0 -1px;
        }

        .dropdown-item {
            transition: all 0.3s ease;
            border-radius: 8px;
            margin: 2px 8px;
            padding: 0.75rem 1rem;
            color: white;
        }

        .dropdown-item:hover {
            background: #444444;
            transform: translateX(5px);
            color: white;
        }

        .dropdown-item.text-danger:hover {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626 !important;
        }

        /* Dashboard Container */
        .dashboard-container {
            padding-top: 100px;
            position: relative;
            z-index: 2;
        }

        .dashboard-welcome-modern {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 3rem;
            margin-bottom: 2rem;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
        }

        .welcome-title-modern {
            font-size: 2.5rem;
            font-weight: 800;
            color: white;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #ffffff, #cccccc, #999999);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .welcome-subtitle-modern {
            font-size: 1.25rem;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 0;
            line-height: 1.6;
        }

        .content-card-modern {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
            transition: all 0.3s ease;
            margin-bottom: 2rem;
        }

        .content-card-modern:hover {
            transform: translateY(-5px);
            border-color: rgba(255, 255, 255, 0.3);
            box-shadow: 0 35px 70px rgba(0, 0, 0, 0.5);
        }

        .content-card-modern .card-header {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1), rgba(200, 200, 200, 0.1));
            color: white;
            border-radius: 20px 20px 0 0;
            border: none;
            padding: 1.5rem;
            font-weight: 600;
        }

        .content-card-modern .card-body {
            padding: 2rem;
        }

        .content-card-modern h5 {
            color: white;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .content-card-modern p {
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 0.5rem;
        }

        .content-card-modern .text-muted {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        .stat-card-modern {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 2rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card-modern:hover {
            transform: translateY(-5px);
            border-color: rgba(255, 255, 255, 0.3);
            box-shadow: 0 35px 70px rgba(0, 0, 0, 0.5);
        }

        .stat-card-modern .icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            color: white;
        }

        .stat-card-modern h3 {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: white;
        }

        .stat-card-modern p {
            font-size: 1.1rem;
            opacity: 0.95;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.8);
        }

        .stat-card-modern small {
            font-size: 0.9rem;
            opacity: 0.85;
            color: rgba(255, 255, 255, 0.6);
            font-weight: 400;
        }

        /* Buttons */
        .btn-modern-dashboard {
            background: linear-gradient(135deg, #333333 0%, #555555 100%);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.4);
        }

        .btn-modern-dashboard:hover {
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.6);
        }

        .btn-outline-modern {
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.3);
            background: transparent;
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .btn-outline-modern:hover {
            color: white;
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.5);
            transform: translateY(-2px);
        }

        /* Activity Items */
        .activity-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 0.5rem;
            background: rgba(255, 255, 255, 0.05);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .activity-item:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(5px);
            border-color: rgba(255, 255, 255, 0.2);
        }

        .activity-icon {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            margin-right: 1rem;
            flex-shrink: 0;
            background: rgba(255, 255, 255, 0.1);
        }

        .activity-content h6 {
            margin-bottom: 0.25rem;
            font-weight: 600;
            color: white;
            font-size: 1rem;
        }

        .activity-content p {
            margin-bottom: 0.25rem;
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.95rem;
            font-weight: 400;
        }

        .activity-content small {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.85rem;
            font-weight: 500;
        }

        /* List Group Items */
        .list-group-item {
            border: none;
            border-radius: 10px !important;
            margin-bottom: 0.5rem;
            background: rgba(255, 255, 255, 0.05);
            transition: all 0.3s ease;
            padding: 1rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .list-group-item:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(5px);
            border-color: rgba(255, 255, 255, 0.2);
        }

        .list-group-item h6 {
            color: white;
            font-weight: 600;
            font-size: 1rem;
            margin-bottom: 0.25rem;
        }

        .list-group-item p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
            font-weight: 400;
            margin-bottom: 0.25rem;
        }

        .list-group-item small {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.85rem;
            font-weight: 500;
        }

        /* Avatar */
        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #333333 0%, #555555 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.1rem;
        }

        /* Badge */
        .badge {
            font-size: 0.75rem;
            padding: 0.5rem 0.75rem;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.1) !important;
            color: white !important;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        /* Pulse Animation */
        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        /* Chart Container */
        .chart-container {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border-radius: 15px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Admin Dashboard Specific Styles */
        .admin-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .admin-quick-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 2rem;
        }

        .admin-quick-action-btn {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 1rem 1.5rem;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
        }

        .admin-quick-action-btn:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
            color: white;
            text-decoration: none;
        }

        .admin-quick-action-btn i {
            font-size: 1.2rem;
            color: rgba(255, 255, 255, 0.8);
        }

        .admin-section-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: white;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .admin-section-title i {
            color: rgba(255, 255, 255, 0.8);
        }

        /* Enhanced Activity Feed */
        .activity-feed {
            scrollbar-width: thin;
            scrollbar-color: rgba(255, 255, 255, 0.3) transparent;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px;
        }

        .activity-feed::-webkit-scrollbar {
            width: 6px;
        }

        .activity-feed::-webkit-scrollbar-track {
            background: transparent;
        }

        .activity-feed::-webkit-scrollbar-thumb {
            background-color: rgba(255, 255, 255, 0.3);
            border-radius: 3px;
        }

        .activity-feed::-webkit-scrollbar-thumb:hover {
            background-color: rgba(255, 255, 255, 0.5);
        }

        /* Activity Feed Content */
        .activity-feed .text-center {
            color: rgba(255, 255, 255, 0.8);
        }

        .activity-feed .text-muted {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        .activity-feed .spinner-border {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        /* Activity Footer */
        .card-footer {
            background: rgba(255, 255, 255, 0.05) !important;
            border-top: 1px solid rgba(255, 255, 255, 0.1) !important;
            color: rgba(255, 255, 255, 0.8);
        }

        .card-footer .text-muted {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        .card-footer .btn-outline-primary {
            color: rgba(255, 255, 255, 0.8);
            border-color: rgba(255, 255, 255, 0.3);
            background: transparent;
        }

        .card-footer .btn-outline-primary:hover {
            color: white;
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.5);
        }

        /* Loading States */
        .spinner-border-sm {
            width: 1rem;
            height: 1rem;
            color: rgba(255, 255, 255, 0.8);
        }

        /* Recent Sessions Styling */
        .list-group-item {
            background: rgba(255, 255, 255, 0.05) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            color: rgba(255, 255, 255, 0.9) !important;
        }

        .list-group-item:hover {
            background: rgba(255, 255, 255, 0.1) !important;
            border-color: rgba(255, 255, 255, 0.2) !important;
        }

        .list-group-item .text-muted {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        .list-group-item .badge {
            background: rgba(102, 126, 234, 0.3) !important;
            color: white !important;
            border: 1px solid rgba(102, 126, 234, 0.5);
        }

        /* Empty State Styling */
        .text-center .text-muted {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        /* Chart Container */
        .chart-container {
            background: rgba(255, 255, 255, 0.05) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
        }

        /* Refresh Button */
        #refresh-activities:active {
            transform: rotate(180deg);
            transition: transform 0.3s ease;
        }

        /* Mobile Navigation */
        @media (max-width: 768px) {
            .navbar-nav {
                padding: 0.5rem 0;
                background: rgba(255, 255, 255, 0.05);
                border-radius: 15px;
                margin-top: 1rem;
            }
            
            .nav-link-modern {
                padding: 0.5rem 0.75rem;
                margin: 0.1rem 0;
                border-radius: 10px;
                text-align: center;
            }
            
            .dropdown-menu {
                position: static !important;
                transform: none !important;
                box-shadow: none;
                background: #2d2d2d;
                border: 1px solid #444444;
                margin: 0.5rem 0;
            }

            .admin-quick-actions {
                flex-direction: column;
            }

            .admin-stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
