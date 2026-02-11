<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Clever Creator - AI Creative Canvas</title>
    <link rel="shortcut icon" type="image/png" href="{{ config('filesystems.disks.azure.url') . config('filesystems.disks.azure.container') . '/' . $siteSettings->favicon }}">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&amp;family=Inter:wght@300;400;500;600&amp;display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&amp;display=swap" rel="stylesheet"/>
    <script id="tailwind-config">
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        "cyber-blue": "#00f3ff",
                        "cyber-pink": "#ff00e5",
                        "cyber-green": "#39ff14",
                        "pastel-bg": "#f8f9ff",
                        "primary": "#135bec",
                        "background-light": "#f6f6f8",
                        "background-dark": "#101622",
                    },
                    fontFamily: {
                        "display": ["Quicksand", "sans-serif"],
                        "body": ["Inter", "sans-serif"],
                        "studio": ["Space Grotesk", "sans-serif"]
                    },
                    borderRadius: {
                        "2xl": "1.5rem",
                        "3xl": "2rem",
                    },
                },
            },
        }
    </script>
    <style type="text/tailwindcss">
        @layer base {
            body {
                @apply font-body text-slate-700 bg-pastel-bg;
            }
            h1, h2, h3, h4 {
                @apply font-display;
            }
        }
        .hero-gradient {
            background: linear-gradient(135deg, #00f3ff20 0%, #ff00e520 50%, #39ff1420 100%);
        }
        .masonry-grid {
            column-count: 1;
            column-gap: 1rem;
        }
        @media (min-width: 768px) {
            .masonry-grid { column-count: 2; }
        }
        @media (min-width: 1024px) {
            .masonry-grid { column-count: 3; }
        }
        .masonry-item {
            break-inside: avoid;
            margin-bottom: 1rem;
        }
        .neon-border-hover:hover {
            box-shadow: 0 0 15px rgba(0, 243, 255, 0.3);
            border-color: #00f3ff;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }
        .glass-button {
            background: rgba(19, 91, 236, 0.2);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(19, 91, 236, 0.3);
            box-shadow: 0 0 20px rgba(19, 91, 236, 0.15);
            transition: all 0.3s ease;
        }
        .glass-button:hover {
            background: rgba(19, 91, 236, 0.3);
            box-shadow: 0 0 30px rgba(19, 91, 236, 0.25);
        }
        .shimmer {
            background: linear-gradient(90deg, #161d2c 25%, #1e293b 50%, #161d2c 75%);
            background-size: 200% 100%;
            animation: shimmer 2s infinite linear;
        }
        @keyframes shimmer {
            from { background-position: 200% 0; }
            to { background-position: -200% 0; }
        }

        /* Regeneration Border Glow Animation */
        @keyframes regen-glow {
            0%, 100% {
                box-shadow: 0 0 10px rgba(139, 92, 246, 0.3), 0 0 20px rgba(139, 92, 246, 0.2);
            }
            50% {
                box-shadow: 0 0 20px rgba(139, 92, 246, 0.5), 0 0 30px rgba(139, 92, 246, 0.3);
            }
        }

        /* Generation Loading Animation */
        .generation-loader {
            display: none;
            position: absolute;
            inset: 0;
            z-index: 20;
            background: radial-gradient(ellipse at center, rgba(19, 91, 236, 0.08) 0%, transparent 70%);
        }
        .generation-loader.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .loader-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 2rem;
        }
        .loader-orbs {
            position: relative;
            width: 120px;
            height: 120px;
        }
        .loader-orb {
            position: absolute;
            border-radius: 50%;
            animation: orbit 3s linear infinite;
            will-change: transform;
        }
        .loader-orb:nth-child(1) {
            width: 12px;
            height: 12px;
            background: #00f3ff;
            box-shadow: 0 0 20px #00f3ff, 0 0 40px rgba(0, 243, 255, 0.4);
            top: 0;
            left: 50%;
            margin-left: -6px;
            animation-duration: 2s;
        }
        .loader-orb:nth-child(2) {
            width: 10px;
            height: 10px;
            background: #ff00e5;
            box-shadow: 0 0 20px #ff00e5, 0 0 40px rgba(255, 0, 229, 0.4);
            top: 50%;
            right: 0;
            margin-top: -5px;
            animation-duration: 2.5s;
            animation-delay: -0.5s;
        }
        .loader-orb:nth-child(3) {
            width: 8px;
            height: 8px;
            background: #39ff14;
            box-shadow: 0 0 20px #39ff14, 0 0 40px rgba(57, 255, 20, 0.4);
            bottom: 0;
            left: 50%;
            margin-left: -4px;
            animation-duration: 3s;
            animation-delay: -1s;
        }
        .loader-orb:nth-child(4) {
            width: 6px;
            height: 6px;
            background: #fbbf24;
            box-shadow: 0 0 15px #fbbf24;
            top: 50%;
            left: 0;
            margin-top: -3px;
            animation-duration: 2.2s;
            animation-delay: -1.5s;
        }
        @keyframes orbit {
            from { transform: rotate(0deg) translateX(50px) rotate(0deg); }
            to { transform: rotate(360deg) translateX(50px) rotate(-360deg); }
        }
        .loader-center {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, rgba(19, 91, 236, 0.3), rgba(0, 243, 255, 0.2));
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(0, 243, 255, 0.3);
            animation: pulse-glow 2s ease-in-out infinite;
            will-change: transform, box-shadow;
        }
        .loader-center span {
            font-size: 28px;
            color: #00f3ff;
            animation: icon-pulse 2s ease-in-out infinite;
        }
        @keyframes pulse-glow {
            0%, 100% {
                transform: translate(-50%, -50%) scale(1);
                box-shadow: 0 0 30px rgba(0, 243, 255, 0.3);
            }
            50% {
                transform: translate(-50%, -50%) scale(1.05);
                box-shadow: 0 0 50px rgba(0, 243, 255, 0.5), 0 0 80px rgba(19, 91, 236, 0.3);
            }
        }
        @keyframes icon-pulse {
            0%, 100% { opacity: 0.7; }
            50% { opacity: 1; }
        }
        .loader-text {
            text-align: center;
        }
        .loader-text h4 {
            color: white;
            font-size: 1.125rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            letter-spacing: 0.05em;
        }
        .loader-text p {
            color: #64748b;
            font-size: 0.875rem;
        }
        .loader-dots {
            display: inline-flex;
            gap: 4px;
            margin-left: 2px;
        }
        .loader-dots span {
            width: 4px;
            height: 4px;
            background: #00f3ff;
            border-radius: 50%;
            animation: dot-bounce 1.4s ease-in-out infinite;
        }
        .loader-dots span:nth-child(1) { animation-delay: 0s; }
        .loader-dots span:nth-child(2) { animation-delay: 0.2s; }
        .loader-dots span:nth-child(3) { animation-delay: 0.4s; }
        @keyframes dot-bounce {
            0%, 80%, 100% { opacity: 0.3; transform: scale(1); }
            40% { opacity: 1; transform: scale(1.3); }
        }
        .loader-progress {
            width: 200px;
            height: 3px;
            background: rgba(30, 41, 59, 0.8);
            border-radius: 3px;
            overflow: hidden;
            margin-top: 0.5rem;
        }
        .loader-progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #00f3ff, #135bec, #ff00e5);
            background-size: 200% 100%;
            border-radius: 3px;
            animation: progress-flow 2s linear infinite, progress-width 8s ease-out forwards;
            will-change: transform;
        }
        @keyframes progress-flow {
            from { background-position: 200% 0; }
            to { background-position: -200% 0; }
        }
        @keyframes progress-width {
            0% { width: 5%; }
            50% { width: 60%; }
            80% { width: 85%; }
            100% { width: 95%; }
        }
        /* Regenerate Button Loading Animation */
        @keyframes regenerate-spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        @keyframes regenerate-pulse {
            0%, 100% { 
                box-shadow: 0 0 0 0 rgba(19, 91, 236, 0.7);
                opacity: 1;
            }
            50% { 
                box-shadow: 0 0 0 8px rgba(19, 91, 236, 0);
                opacity: 0.9;
            }
        }
        .regenerate-loading .regenerate-icon {
            animation: regenerate-spin 1s linear infinite !important;
            transform: none !important;
        }
        .regenerate-loading {
            animation: regenerate-pulse 2s ease-in-out infinite;
            position: relative;
            overflow: hidden;
        }
        .regenerate-loading::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            animation: regenerate-shimmer 2s infinite;
        }
        @keyframes regenerate-shimmer {
            0% { left: -100%; }
            100% { left: 100%; }
        }

        /* Back to Top Button */
        .back-to-top-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 999;
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, rgba(19, 91, 236, 0.9), rgba(139, 92, 246, 0.9));
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            color: white;
            cursor: pointer;
            display: none;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(19, 91, 236, 0.4);
            backdrop-filter: blur(10px);
        }
        .back-to-top-btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 25px rgba(19, 91, 236, 0.6);
            background: linear-gradient(135deg, rgba(19, 91, 236, 1), rgba(139, 92, 246, 1));
        }
        .back-to-top-btn:active {
            transform: translateY(-2px);
        }
        .back-to-top-btn.show {
            display: flex;
            animation: fadeInUp 0.3s ease;
        }
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .workspace-modal {
            display: none;
        }
        .workspace-modal.active {
            display: flex;
        }
        .image-view-modal {
            display: none;
        }
        .image-view-modal.active {
            display: flex;
        }
        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
            height: 4px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #232f48;
            border-radius: 10px;
        }
        /* Direct tool load - prevent flash of frontend */
        body.tool-direct-load nav,
        body.tool-direct-load header,
        body.tool-direct-load main:not(#workspaceModal main),
        body.tool-direct-load section:not(#workspaceModal section) {
            display: none !important;
        }
        body.tool-direct-load #workspaceModal {
            display: flex !important;
        }
        /* Compact grid layout for form fields */
        #featuresSection {
            display: block;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.5rem;
        }
        
        /* 3 columns on wider screens */
        @media (min-width: 1400px) {
            .features-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        
        /* Single column for very small screens */
        @media (max-width: 640px) {
            .features-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .feature-item {
            margin-bottom: 0;
        }
        
        .feature-item label {
            margin-bottom: 0.25rem;
        }
        
        .feature-item .text-slate-500 {
            font-size: 9px;
            line-height: 1.2;
        }
        
        /* Make sections more compact */
        .sidebar-section {
            margin-bottom: 0.75rem;
        }
        
        /* Compact image uploads grid */
        #imageUploadsSection {
            margin-bottom: 0.5rem;
        }
        
        .image-uploads-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.625rem;
        }
        
        /* 3 columns on wider screens */
        @media (min-width: 1400px) {
            .image-uploads-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        
        /* Single column for very small screens */
        @media (max-width: 640px) {
            .image-uploads-grid {
                grid-template-columns: 1fr;
            }
        }
        
        #imageUploadsSection [data-upload-container] {
            margin-bottom: 0;
        }
        
        #imageUploadsSection .image-dropzone {
            padding: 0.5rem 0.75rem;
            min-height: 3rem;
        }
        
        #imageUploadsSection .size-6 {
            width: 1.75rem;
            height: 1.75rem;
        }
        
        #imageUploadsSection .material-symbols-outlined {
            font-size: 1rem;
        }
        
        /* Compact image preview thumbnails */
        #imageUploadsSection .image-preview-thumbnail {
            width: 65px;
            height: 65px;
        }
        
        /* Ensure text doesn't overflow in compact layout */
        #imageUploadsSection .truncate {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        /* Expandable prompt section */
        #prefixTextSection textarea {
            min-height: 3rem;
            max-height: 12rem;
            resize: vertical;
            overflow-y: auto;
        }
        /* Workspace sidebar collapse behaviour */
        #workspaceLayout.sidebar-collapsed #workspaceSidebar {
            display: none;
        }
        #workspaceLayout.sidebar-collapsed #workspacePreview {
            width: 100% !important;
        }
        /* Compact form inputs */
        .compact-input {
            padding: 0.375rem 0.75rem;
            font-size: 0.75rem;
        }
        /* Image preview thumbnail styling */
        .image-preview-thumbnail {
            flex-shrink: 0;
        }
        .image-preview-thumbnail img {
            transition: transform 0.2s ease;
        }
        .image-preview-thumbnail:hover img {
            transform: scale(1.05);
        }
        /* Image Modal Styles */
        .image-modal {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 200;
            background: rgba(0, 0, 0, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        .image-modal.active {
            display: flex;
            opacity: 1;
        }
        .image-modal-content {
            position: relative;
            max-width: 90vw;
            max-height: 90vh;
            width: 100%;
            margin: auto;
            display: flex;
            gap: 2rem;
            padding: 2rem;
            overflow: hidden;
        }
        .modal-image-container {
            flex: 1;
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 1.5rem;
            min-height: 0;
        }
        .modal-image-container img {
            max-width: 100%;
            max-height: calc(70vh - 120px);
            object-fit: contain;
            border-radius: 1rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.8);
            z-index: 2;
            position: relative;
            flex-shrink: 1;
            cursor: zoom-in;
            transition: transform 0.2s ease;
        }
        .modal-image-container img:hover {
            transform: scale(1.02);
        }
        .fullscreen-viewer {
            position: fixed;
            inset: 0;
            z-index: 210;
            background: rgba(0, 0, 0, 0.96);
            display: none;
            align-items: center;
            justify-content: center;
        }
        .fullscreen-viewer.active {
            display: flex;
        }
        .fullscreen-image {
            max-width: 100vw;
            max-height: 100vh;
            object-fit: contain;
            cursor: zoom-out;
        }
        .fullscreen-close {
            position: absolute;
            top: 1.5rem;
            right: 2rem;
            border: none;
            background: rgba(0, 0, 0, 0.6);
            border-radius: 9999px;
            color: white;
            padding: 0.5rem 0.9rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background 0.2s ease, transform 0.2s ease;
        }
        .fullscreen-close:hover {
            background: rgba(0, 0, 0, 0.85);
            transform: translateY(-1px);
        }
        .modal-details {
            width: 400px;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            max-height: 90vh;
            overflow-y: auto;
        }
        .modal-details-section {
            margin-bottom: 1.5rem;
        }
        .modal-details-heading {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.75rem;
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.75rem;
            letter-spacing: 0.15em;
            text-transform: uppercase;
            font-weight: 500;
        }
        .neural-description {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.85rem;
            line-height: 1.6;
            font-weight: 300;
        }
        .technical-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        .technical-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        .technical-label {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.7rem;
            letter-spacing: 0.1em;
            text-transform: uppercase;
        }
        .technical-value {
            color: white;
            font-size: 0.85rem;
            font-weight: 500;
        }
        .modal-close {
            position: absolute;
            top: 1.75rem;
            left: 2.5rem;
            border: none;
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-radius: 9999px;
            color: white;
            font-size: 0.75rem;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.65rem 1.25rem;
            transition: all 0.25s ease;
            z-index: 20;
        }
        .modal-close:hover {
            background: rgba(255, 255, 255, 0.16);
            transform: translateY(-1px);
        }
        .modal-close span.material-symbols-outlined {
            font-size: 1.1rem;
        }
        .modal-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 2.5rem;
            height: 2.5rem;
            border: none;
            background: rgba(255, 255, 255, 0.06);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border-radius: 50%;
            color: white;
            font-size: 1.4rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            z-index: 10;
        }
        .modal-nav:hover {
            background: rgba(43, 108, 238, 0.6);
            transform: translateY(-50%) scale(1.1);
        }
        .modal-nav.prev {
            left: 1rem;
        }
        .modal-nav.next {
            right: 1rem;
        }
        .modal-thumbnails-container {
            position: relative;
            width: 100%;
            max-width: 600px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.75rem;
            margin-top: auto;
            padding-top: 1rem;
            flex-shrink: 0;
            z-index: 1;
        }
        .modal-thumbnails-label {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.7rem;
            letter-spacing: 0.15em;
            text-transform: uppercase;
            font-weight: 400;
        }
        .modal-thumbnails {
            display: flex;
            gap: 0.5rem;
            padding: 0;
        }
        .modal-thumbnail {
            width: 4rem;
            height: 4rem;
            border-radius: 0.5rem;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.15);
            background-size: cover;
            background-position: center;
            opacity: 0.6;
            cursor: pointer;
            transition: all 0.3s ease;
            flex-shrink: 0;
        }
        .modal-thumbnail:hover {
            opacity: 0.9;
            transform: translateY(-2px);
            border-color: rgba(255, 255, 255, 0.3);
        }
        .modal-thumbnail.active {
            opacity: 1;
            border-color: rgba(59, 130, 246, 0.8);
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.4);
        }
        .modal-action-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1rem;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 0.5rem;
            color: white;
            cursor: pointer;
            transition: all 0.25s ease;
            font-size: 0.75rem;
        }
        .modal-action-btn:hover {
            background: rgba(43, 108, 238, 0.3);
            border-color: rgba(43, 108, 238, 0.5);
            transform: translateY(-1px);
        }
        .modal-action-btn.favorited {
            background: rgba(251, 191, 36, 0.15);
            border-color: rgba(251, 191, 36, 0.4);
        }
        .modal-action-btn.favorited:hover {
            background: rgba(251, 191, 36, 0.25);
            border-color: rgba(251, 191, 36, 0.6);
        }
        .glass-panel {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        @media (max-width: 1024px) {
            .image-modal {
                overflow-y: auto;
                overflow-x: hidden;
                align-items: flex-start;
            }
            .image-modal-content {
                flex-direction: column;
                max-width: 95vw;
                max-height: none;
                overflow: visible;
                margin: 0 auto;
                padding: 1rem;
            }
            .modal-image-container {
                min-height: auto;
                padding-bottom: 1rem;
            }
            .modal-image-container img {
                max-height: 50vh;
            }
            .modal-thumbnails-container {
                margin-top: 1rem;
                margin-bottom: 1.5rem;
                padding-bottom: 1rem;
            }
            .modal-details {
                width: 100%;
                max-height: none;
                overflow-y: visible;
            }
            .modal-action-btn {
                padding: 0.5rem 0.65rem;
                font-size: 0.7rem;
            }
        }
    </style>
</head>
<body class="selection:bg-cyber-pink/30">
<!-- Inline script to check hash and prevent flash of wrong content -->
<script>
    (function() {
        const hash = window.location.hash;
        if (hash && hash.startsWith('#tool=')) {
            // Add a class to body to hide main content and show workspace immediately
            document.body.classList.add('tool-direct-load');
        }
    })();
</script>
<nav class="fixed top-0 w-full z-50 bg-white/70 backdrop-blur-xl border-b border-slate-100">
    <div class="max-w-7xl mx-auto px-6 h-20 flex items-center justify-between">
        <div class="flex items-center gap-2">
            <div class="size-10 bg-gradient-to-br from-cyber-blue via-cyber-pink to-cyber-green rounded-xl flex items-center justify-center text-white shadow-lg">
                <span class="material-symbols-outlined font-bold text-white">palette</span>
            </div>
            <div>
                <h1 class="text-xs font-semibold tracking-[0.22em] uppercase text-slate-500">Clever Creator AI</h1>
                <p class="text-sm font-bold tracking-tight text-slate-900">Visual Tools Studio</p>
            </div>
        </div>
        <div class="hidden lg:flex items-center gap-8 text-[11px] font-medium tracking-[0.18em] uppercase">
            <a class="text-slate-500 hover:text-slate-900 transition-colors" href="">Dashboard</a>
            <a class="text-slate-500 hover:text-slate-900 transition-colors" href="">AI Chatbot</a>
            <a class="text-slate-500 hover:text-slate-900 transition-colors" href="">Pricing</a>
            <a class="text-slate-500 hover:text-slate-900 transition-colors" href="">Image Generator</a>
        </div>
        <div class="flex items-center gap-3">
            <a href=""
               class="hidden md:inline-flex items-center gap-2 px-3 py-2 rounded-full border border-slate-200 text-[11px] font-semibold tracking-[0.16em] uppercase text-slate-700 hover:bg-white hover:border-slate-400 transition-all">
                <span class="material-symbols-outlined text-sm text-cyan-500">image</span>
                <span>Gallery</span>
            </a>
            <a href=""
               class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-slate-900 text-white text-[11px] font-semibold tracking-[0.16em] uppercase shadow-lg hover:bg-slate-800 transition-all">
                <span class="material-symbols-outlined text-sm text-amber-400">home</span>
                <span>Dashboard</span>
            </a>
        </div>
    </div>
</nav>

<header class="relative pt-20 overflow-hidden min-h-[70vh] flex items-center">
    <div class="absolute inset-0 z-0">
        <img alt="Stunning AI Art Piece" class="w-full h-full object-cover opacity-90" src="https://lh3.googleusercontent.com/aida-public/AB6AXuAIBUNnv6ghWbPcfr3QyZzzk525kVAWEZBppdr9zRUhmLx2ZbXpO9u4_wq8ayJvm1Szpre6HyfjRyFEFAUqgGst_Hm7llxD7YwHbCr9iJXliLRPRXQf45Q5AunNAQseXxbMO1h1eQUZNEjkdeKjlUAXJOlfo5P5lpq5CaGK0z0aazDaUFFcVDlynM4ZLOasgPQNQvOjrWUYFyAIV47nFfdinuFDhjhRVLBQAQNmwa4gDH_ZwmhMal2wNz6-xEx9l5o4-fb3UEZhuc66"/>
        <div class="absolute inset-0 bg-gradient-to-t from-pastel-bg via-transparent to-white/30"></div>
        <div class="absolute inset-0 hero-gradient opacity-40"></div>
    </div>
    <div class="relative z-10 max-w-7xl mx-auto px-6 w-full text-center py-20">
        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/80 backdrop-blur-md border border-white/50 text-slate-800 text-[11px] font-semibold uppercase tracking-[0.18em] mb-6 shadow-sm">
            <span class="flex h-2 w-2 rounded-full bg-cyber-green animate-pulse"></span>
            The Future of Art is Here
        </div>
        <h1 class="text-5xl md:text-7xl font-bold tracking-tight mb-6 text-slate-900 drop-shadow-sm">
            Your AI <br/>
            <span class="bg-clip-text text-transparent bg-gradient-to-r from-cyber-blue via-cyber-pink to-cyber-green">Creative Canvas</span>
        </h1>
        <p class="text-lg md:text-xl text-slate-700 mb-8 max-w-2xl mx-auto leading-relaxed font-light">
            Unleash your imagination with the world's most intuitive AI toolkit designed specifically for the modern digital artist.
        </p>
        <div class="max-w-2xl mx-auto flex flex-col sm:flex-row items-center gap-3">
            <div class="w-full relative group">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-cyber-blue group-focus-within:text-cyber-pink transition-colors text-lg">auto_awesome</span>
                <input id="heroPromptInput" class="w-full pl-11 pr-3 py-4 bg-white/90 backdrop-blur-md border-white border rounded-2xl focus:ring-2 focus:ring-cyber-blue/15 focus:border-cyber-blue outline-none text-sm shadow-xl transition-all" placeholder="Imagine something beautiful..." type="text"/>
            </div>
            <button id="heroGenerateBtn" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 bg-cyber-blue text-slate-900 text-xs font-semibold rounded-2xl hover:bg-white hover:scale-[1.02] transition-all shadow-lg shadow-cyber-blue/20 uppercase tracking-[0.16em]">
                <span class="material-symbols-outlined text-sm">bolt</span>
                <span>Generate</span>
            </button>
        </div>
    </div>
</header>

<main class="max-w-7xl mx-auto px-6 py-16">
    <div class="flex flex-col md:flex-row md:items-end justify-between mb-10 gap-6">
        <div class="max-w-xl">
            <h2 class="text-3xl md:text-4xl font-bold text-slate-900 mb-2">Artistic Toolkit</h2>
            <p class="text-sm md:text-base text-slate-500">Curated tools to transform your vision into masterpieces. Filter by your creative intent.</p>
        </div>
        <div class="flex flex-wrap gap-1.5 justify-end">
            <button class="filter-btn inline-flex items-center justify-center size-9 rounded-full bg-slate-900 text-white shadow-md hover:bg-slate-800 transition-all" data-filter="all" title="All tools">
                <span class="material-symbols-outlined text-[18px]">apps</span>
            </button>
            <button class="filter-btn inline-flex items-center justify-center size-9 rounded-full bg-white text-slate-600 border border-slate-100 hover:border-cyber-blue hover:text-cyber-blue hover:bg-cyber-blue/5 transition-all" data-filter="generative" title="Generative tools">
                <span class="material-symbols-outlined text-[18px]">auto_awesome</span>
            </button>
            <button class="filter-btn inline-flex items-center justify-center size-9 rounded-full bg-white text-slate-600 border border-slate-100 hover:border-cyber-pink hover:text-cyber-pink hover:bg-cyber-pink/5 transition-all" data-filter="enhancement" title="Enhancement tools">
                <span class="material-symbols-outlined text-[18px]">tune</span>
            </button>
            <button class="filter-btn inline-flex items-center justify-center size-9 rounded-full bg-white text-slate-600 border border-slate-100 hover:border-cyber-green hover:text-cyber-green hover:bg-cyber-green/5 transition-all" data-filter="restoration" title="Restoration tools">
                <span class="material-symbols-outlined text-[18px]">healing</span>
            </button>
        </div>
    </div>
    <div class="masonry-grid">
        @forelse($tools as $tool)
            @php
                $iconClass = match($tool->category) {
                    'generative' => 'bg-cyber-blue/10 text-cyber-blue',
                    'enhancement' => 'bg-cyber-pink/10 text-cyber-pink',
                    'restoration' => 'bg-cyber-green/10 text-cyber-green',
                    default => 'bg-slate-100 text-slate-900'
                };
                $previewImage = $tool->preview_image ? asset('storage/' . $tool->preview_image) : 'https://via.placeholder.com/400x500?text=' . urlencode($tool->name);
            @endphp
            <div class="masonry-item tool-card" data-tool="{{ $tool->slug }}" data-category="{{ $tool->category }}">
                <div class="group relative bg-white rounded-3xl overflow-hidden border border-slate-100 transition-all hover:shadow-xl hover:-translate-y-0.5 neon-border-hover">
                    <img alt="{{ $tool->name }}" class="w-full aspect-[16/9] object-cover transition-transform duration-700 group-hover:scale-105 cursor-pointer" src="{{ $previewImage }}">
                    <div class="p-4">
                        <div class="flex justify-between items-start mb-3">
                            <h3 class="text-base md:text-lg font-semibold text-slate-900">{{ $tool->name }}</h3>
                            @if($tool->icon)
                                <span class="p-2 {{ $iconClass }} rounded-xl material-symbols-outlined text-white text-base">{{ $tool->icon }}</span>
                            @endif
                        </div>
                        @if($tool->description)
                            <p class="text-slate-600 mb-4 font-body leading-relaxed text-xs md:text-sm line-clamp-3">{{ $tool->description }}</p>
                        @endif
                        <div class="flex items-center justify-between">
                            <span class="inline-flex items-center gap-1 text-[10px] uppercase tracking-[0.16em] text-slate-400">
                                <span class="material-symbols-outlined text-[14px] text-slate-300">brush</span>
                                <span>{{ ucfirst($tool->category) }}</span>
                            </span>
                            <button class="tool-open-btn inline-flex items-center justify-center size-9 rounded-2xl border border-slate-200 text-slate-700 hover:bg-slate-900 hover:text-white hover:border-slate-900 transition-all shadow-sm" data-tool-id="{{ $tool->id }}" data-tool-slug="{{ $tool->slug }}" title="Open workspace">
                                <span class="material-symbols-outlined text-[18px]">arrow_outward</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12 text-center py-12">
                <p class="text-xl text-slate-500">No visual tools available yet.</p>
            </div>
        @endforelse
    </div>
    <div class="mt-10 text-center">
        <button class="inline-flex items-center justify-center size-10 rounded-full bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300 transition-all text-slate-500 shadow-sm mx-auto" title="Browse more tools">
            <span class="material-symbols-outlined text-[20px] text-cyber-blue">unfold_more</span>
        </button>
    </div>
</main>

<!-- Workspace Modal -->
<div id="workspaceModal" class="workspace-modal fixed inset-0 z-[100] bg-[#0b1120] font-studio text-white min-h-screen flex flex-col">
    <!-- Top Navigation Bar -->
    <header class="flex items-center justify-between whitespace-nowrap border-b border-[#1e293b]/50 px-6 py-4 bg-[#0f172a]">
        <div class="flex items-center gap-4">
            <button id="closeWorkspace" class="p-2 hover:bg-[#1e293b] rounded-lg transition-colors">
                <span class="material-symbols-outlined text-cyber-blue">arrow_back_ios</span>
            </button>
            <div class="size-8 text-primary opacity-80">
                <svg fill="none" viewbox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
                    <path d="M13.8261 30.5736C16.7203 29.8826 20.2244 29.4783 24 29.4783C27.7756 29.4783 31.2797 29.8826 34.1739 30.5736C36.9144 31.2278 39.9967 32.7669 41.3563 33.8352L24.8486 7.36089C24.4571 6.73303 23.5429 6.73303 23.1514 7.36089L6.64374 33.8352C8.00331 32.7669 11.0856 31.2278 13.8261 30.5736Z" fill="currentColor"></path>
                    <path clip-rule="evenodd" d="M39.998 35.764C39.9944 35.7463 39.9875 35.7155 39.9748 35.6706C39.9436 35.5601 39.8949 35.4259 39.8346 35.2825C39.8168 35.2403 39.7989 35.1993 39.7813 35.1602C38.5103 34.2887 35.9788 33.0607 33.7095 32.5189C30.9875 31.8691 27.6413 31.4783 24 31.4783C20.3587 31.4783 17.0125 31.8691 14.2905 32.5189C12.0012 33.0654 9.44505 34.3104 8.18538 35.1832C8.17384 35.2075 8.16216 35.233 8.15052 35.2592C8.09919 35.3751 8.05721 35.4886 8.02977 35.589C8.00356 35.6848 8.00039 35.7333 8.00004 35.7388C8.00004 35.739 8 35.7393 8.00004 35.7388C8.00004 35.7641 8.0104 36.0767 8.68485 36.6314C9.34546 37.1746 10.4222 37.7531 11.9291 38.2772C14.9242 39.319 19.1919 40 24 40C28.8081 40 33.0758 39.319 36.0709 38.2772C37.5778 37.7531 38.6545 37.1746 39.3151 36.6314C39.9006 36.1499 39.9857 35.8511 39.998 35.764ZM4.95178 32.7688L21.4543 6.30267C22.6288 4.4191 25.3712 4.41909 26.5457 6.30267L43.0534 32.777C43.0709 32.8052 43.0878 32.8338 43.104 32.8629L41.3563 33.8352C43.104 32.8629 43.1038 32.8626 43.104 32.8629L43.1051 32.865L43.1065 32.8675L43.1101 32.8739L43.1199 32.8918C43.1276 32.906 43.1377 32.9246 43.1497 32.9473C43.1738 32.9925 43.2062 33.0545 43.244 33.1299C43.319 33.2792 43.4196 33.489 43.5217 33.7317C43.6901 34.1321 44 34.9311 44 35.7391C44 37.4427 43.003 38.7775 41.8558 39.7209C40.6947 40.6757 39.1354 41.4464 37.385 42.0552C33.8654 43.2794 29.133 44 24 44C18.867 44 14.1346 43.2794 10.615 42.0552C8.86463 41.4464 7.30529 40.6757 6.14419 39.7209C4.99695 38.7775 3.99999 37.4427 3.99999 35.7391C3.99999 34.8725 4.29264 34.0922 4.49321 33.6393C4.60375 33.3898 4.71348 33.1804 4.79687 33.0311C4.83898 32.9556 4.87547 32.8935 4.9035 32.8471C4.91754 32.8238 4.92954 32.8043 4.93916 32.7889L4.94662 32.777L4.95178 32.7688ZM35.9868 29.004L24 9.77997L12.0131 29.004C12.4661 28.8609 12.9179 28.7342 13.3617 28.6282C16.4281 27.8961 20.0901 27.4783 24 27.4783C27.9099 27.4783 31.5719 27.8961 34.6383 28.6282C35.082 28.7342 35.5339 28.8609 35.9868 29.004Z" fill="currentColor" fill-rule="evenodd"></path>
                </svg>
            </div>
            <div class="flex items-center gap-3">
                <h2 class="text-white text-base font-semibold" id="workspaceToolName">AI Studio Pro</h2>
                <button id="toggleSidebarBtn"
                        type="button"
                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md bg-[#020617] hover:bg-[#111827] text-[10px] text-slate-200 border border-[#1f2937] transition-all"
                        title="Collapse sidebar">
                    <span class="material-symbols-outlined text-sm text-sky-400" data-role="icon">chevron_left</span>
                    <span class="hidden sm:inline" data-role="label">Hide sidebar</span>
                </button>
            </div>
        </div>
        <div class="flex flex-1 justify-end gap-6 items-center">
            <nav class="hidden md:flex items-center gap-6 text-[11px] font-medium tracking-[0.18em] uppercase">
                {{-- <a class="text-slate-500 hover:text-white transition-colors" href="{{ route('user.dashboard') }}">Dashboard</a>
                <a class="text-slate-500 hover:text-white transition-colors" href="{{ Auth::check() ? route('chat.new') : route('login') }}">AI Chatbot</a>
                <a class="text-slate-500 hover:text-white transition-colors" href="{{ route('pricing') }}">Pricing</a>
                <a class="text-slate-500 hover:text-white transition-colors" href="{{ route('ai.image.gallery.infinite') }}">My Gallery</a> --}}
            </nav>
            <div class="h-5 w-px bg-[#334155]"></div>
            <a href=""
               class="flex items-center justify-center rounded-lg h-9 px-5 bg-primary hover:bg-primary/90 text-white text-[11px] font-bold tracking-[0.16em] uppercase transition-all">
                <span class="material-symbols-outlined text-sm mr-1 text-amber-300">auto_awesome</span>
                Generator
            </a>
        </div>
    </header>
    <!-- Main Workspace -->
    <main id="workspaceLayout" class="flex-1 flex overflow-hidden">
        <!-- Sidebar Controls (35%) -->
        <aside id="workspaceSidebar" class="w-[35%] flex flex-col border-r border-[#1e293b]/50 bg-[#0f172a] overflow-y-auto custom-scrollbar">
            <div class="p-3">
                <!-- Breadcrumbs -->
                <div class="flex items-center justify-between mb-2.5">
                    <div class="flex items-center gap-2">
                        <span class="text-slate-500 text-xs font-semibold uppercase tracking-[0.12em]">Workspace</span>
                        <span class="text-slate-700 text-xs">/</span>
                        <span class="text-white text-xs font-semibold uppercase tracking-[0.12em]" id="workspaceBreadcrumb">Image Generator</span>
                    </div>
                    <button id="resetToolBtn" class="group flex items-center gap-1 px-2 py-1 rounded-md bg-amber-500/10 hover:bg-amber-500/20 border border-amber-500/30 hover:border-amber-500/50 transition-all" title="Reset all parameters to default">
                        <span class="material-symbols-outlined text-sm text-amber-400 group-hover:rotate-180 transition-transform duration-500">refresh</span>
                        <span class="text-[11px] text-amber-400 font-medium tracking-wide uppercase">Reset</span>
                    </button>
                </div>

                <!-- Dynamic Image Uploads Section -->
                <div id="imageUploadsSection" class="mb-2">
                    <!-- Will be populated dynamically based on tool configuration -->
                </div>

                <!-- Optional Prefix Text Section (replaces full prompt) -->
                <div id="prefixTextSection" class="mb-2">
                    <label class="block mb-1 flex items-center justify-between">
                        <span class="text-slate-400 text-xs font-semibold uppercase tracking-[0.1em]">AI Prompt</span>
                        <button type="button" id="optimizePromptBtn" class="group flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-primary/10 hover:bg-primary/20 border border-primary/30 hover:border-primary/50 transition-all" title="Optimize with AI">
                            <span class="material-symbols-outlined text-xs text-primary group-hover:text-primary/80">auto_awesome</span>
                            <span class="text-[11px] text-primary font-medium">Optimize</span>
                        </button>
                    </label>
                    <div class="relative">
                        <textarea id="prefixText" rows="2" class="w-full bg-[#1e293b]/30 border border-[#334155]/50 rounded-md text-white text-sm px-2.5 py-1.5 pr-8 focus:ring-1 focus:ring-primary/50 focus:border-primary/50 placeholder-slate-500 transition-all resize-y hover:border-[#334155]" placeholder="Describe the image you want to create..."></textarea>
                        <div id="optimizeLoader" class="hidden absolute right-2 top-1/2 -translate-y-1/2">
                            <div class="w-4 h-4 border-2 border-primary/30 border-t-primary rounded-full animate-spin"></div>
                        </div>
                    </div>
                    <div class="mt-0.5 flex items-center gap-1 text-[11px] text-slate-500">
                        <span class="material-symbols-outlined text-xs text-sky-400">info</span>
                        <span>Combined with settings below</span>
                    </div>
                </div>

                <!-- Hidden prompt field (for backward compatibility, not shown in UI) -->
                <div id="promptSection" class="mb-8 hidden">
                    <textarea id="workspacePrompt" class="w-full min-h-[160px] bg-slate-50 border-slate-200 rounded-xl text-slate-900 text-sm p-4 focus:ring-1 focus:ring-primary focus:border-primary resize-none placeholder-slate-400" placeholder="Describe the image you want to create in vivid detail..."></textarea>
                </div>

                <!-- Dynamic Features Section -->
                <div id="featuresSection" class="mb-2">
                    <!-- Will be populated dynamically based on tool configuration -->
                </div>
            </div>
            <!-- Actions: Examples + Generate, placed right after the form -->
            <div class="mt-4 p-3 border-t border-[#1e293b]/50 bg-[#0f172a]">
                <!-- Examples Dropdown Button -->
                <div class="relative mb-1.5" id="examplesDropdownContainer">
                    <button id="examplesBtn" class="w-full bg-[#1e293b] hover:bg-[#334155] py-2 rounded-lg flex items-center justify-center gap-2 transition-all border border-[#334155]/50">
                        <span class="material-symbols-outlined text-cyan-400 text-base">lightbulb</span>
                        <span class="text-slate-300 text-sm font-semibold tracking-wide uppercase">Load Example</span>
                        <span class="material-symbols-outlined text-slate-400 text-sm ml-auto">expand_more</span>
                    </button>
                    <!-- Dropdown Menu -->
                    <div id="examplesDropdown" class="hidden absolute bottom-full left-0 right-0 mb-2 bg-[#0f172a] border border-[#334155] rounded-lg shadow-2xl max-h-64 overflow-y-auto custom-scrollbar z-10">
                        <div id="examplesListContainer" class="p-2">
                            <!-- Will be populated dynamically -->
                            <div class="text-center text-slate-500 text-xs py-4">No examples available</div>
                        </div>
                    </div>
                </div>

                <button id="generateBtn" class="w-full bg-primary hover:bg-primary/90 py-2.5 rounded-lg flex items-center justify-center gap-2 group transition-all shadow-lg shadow-primary/20">
                    <span class="material-symbols-outlined text-yellow-300 text-base group-hover:scale-110 transition-transform">bolt</span>
                    <span class="text-white text-sm font-bold tracking-wide uppercase">Generate Image</span>
                </button>
                <p id="creditsDisplay" class="text-center text-[11px] text-slate-500 mt-1.5 uppercase tracking-wider">Powered by Gemini • 2 credits per generation</p>

                <!-- Similar Tools Section -->
                <div id="similarToolsSection" class="mt-4 pt-4 border-t border-[#1e293b]/50">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-white text-xs font-semibold tracking-wide uppercase flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-cyan-400 text-sm">apps</span>
                            Similar Tools
                        </h3>
                    </div>
                    <div id="similarToolsList" class="grid grid-cols-3 gap-2 max-h-64 overflow-y-auto custom-scrollbar">
                        <!-- Similar tools will be populated by JavaScript -->
                    </div>
                </div>
            </div>
        </aside>
        <!-- Preview Area (65%) -->
        <section id="workspacePreview" class="w-[65%] h-full bg-[#0b1120] flex flex-col p-8 overflow-y-auto custom-scrollbar">
            <div class="flex-1 min-h-[320px] rounded-xl border border-[#1e293b]/50 overflow-hidden flex flex-col relative bg-[#0f172a]">
                <!-- Preview Canvas -->
                <div class="flex-1 flex flex-col items-center justify-center p-12 relative overflow-hidden">
                    <!-- Generation Loading Animation -->
                    <div id="generationLoader" class="generation-loader">
                        <div class="loader-container">
                            <div class="loader-orbs">
                                <div class="loader-orb"></div>
                                <div class="loader-orb"></div>
                                <div class="loader-orb"></div>
                                <div class="loader-orb"></div>
                                <div class="loader-center">
                                    <span class="material-symbols-outlined">auto_awesome</span>
                                </div>
                            </div>
                            <div class="loader-text">
                                <h4>Creating Your Image<span class="loader-dots"><span></span><span></span><span></span></span></h4>
                                <p>AI is working its magic</p>
                                <div class="loader-progress">
                                    <div class="loader-progress-bar"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Shimmer Placeholder (legacy) -->
                    <div id="shimmerPlaceholder" class="absolute inset-0 shimmer opacity-30 hidden"></div>
                    <!-- Centered State -->
                    <div id="awaitingState" class="relative z-10 flex flex-col items-center text-center max-w-md">
                        <div class="size-20 rounded-xl bg-[#1e293b] flex items-center justify-center mb-6 border border-[#334155]">
                            <span class="material-symbols-outlined text-sky-500 text-4xl">image</span>
                        </div>
                        <h3 class="text-xl font-semibold mb-2 text-white">Awaiting Input</h3>
                        <p class="text-slate-500 text-sm leading-relaxed">
                            Configure your parameters and click Generate to create your image. Result will appear here.
                        </p>
                        <!-- Test Image Button -->
                        <button id="testImageBtn" class="mt-6 px-4 py-2 bg-primary/20 hover:bg-primary/30 border border-primary/30 rounded-lg text-primary text-sm font-medium transition-all flex items-center gap-2">
                            <span class="material-symbols-outlined text-sm text-emerald-400">science</span>
                            Load Test Image
                        </button>
                    </div>
                    <!-- Test Image (hidden by default, shown when test button clicked) -->
                    <img id="testImage" src="https://images.unsplash.com/photo-1620641788421-7a1c342ea42e?w=800&q=80" alt="Test AI Generated Image" class="hidden w-full h-full object-contain p-4 cursor-pointer test-image-trigger" data-prompt="A beautiful abstract digital art with vibrant colors and flowing shapes, cyberpunk style, neon lights, futuristic" data-model="Stable Diffusion XL" data-provider="Gemini" data-seed="849204857" data-steps="50" data-aspect="16:9">
                    <!-- Generated Image -->
                    <img id="generatedImage" src="" alt="Generated image" class="hidden w-full h-full object-contain p-4 cursor-pointer" data-image-view>
                    <!-- Abstract Background Pattern (Simulated Image Area) -->
                    <div class="absolute inset-12 rounded-lg border border-dashed border-[#334155]/30 flex items-center justify-center pointer-events-none"></div>
                </div>
                <!-- Preview Toolbar -->
                <div class="h-12 border-t border-[#1e293b]/50 px-6 flex items-center justify-between bg-[#0f172a]">
                    <div class="flex gap-4">
                        <span class="text-slate-600 text-xs">Result Preview</span>
                    </div>
                    <div class="flex gap-2">
                        <button id="downloadBtn" class="p-2 rounded-md hover:bg-[#1e293b] text-emerald-400 hover:text-emerald-300 transition-all hidden" title="Download">
                            <span class="material-symbols-outlined text-lg">download</span>
                        </button>
                        <button id="shareBtn" class="p-2 rounded-md hover:bg-[#1e293b] text-sky-400 hover:text-sky-300 transition-all hidden" title="Share">
                            <span class="material-symbols-outlined text-lg">share</span>
                        </button>
                        @if(Auth::check() && Auth::user()->role == 'admin')
                        <button id="saveAsExampleBtn" class="p-2 rounded-md hover:bg-[#1e293b] text-amber-400 hover:text-amber-300 transition-all hidden" title="Save as Example">
                            <span class="material-symbols-outlined text-lg">bookmark_add</span>
                        </button>
                        @endif
                        <button id="regenerateBtn" class="p-2 rounded-md hover:bg-[#1e293b] text-violet-400 hover:text-violet-300 transition-all hidden" title="Regenerate Variations">
                            <span class="material-symbols-outlined text-lg">autorenew</span>
                        </button>
                        <button id="deleteBtn" class="p-2 rounded-md hover:bg-[#1e293b] text-red-400 hover:text-red-300 transition-all hidden" title="Delete">
                            <span class="material-symbols-outlined text-lg">delete</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Recent Regenerations Section (collapsible) -->
            <section id="regenerationsSection" class="mt-6 hidden">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-white text-sm font-semibold tracking-wide uppercase flex items-center gap-2">
                            Recent Regenerations
                            <span class="px-2 py-0.5 bg-violet-500/20 text-violet-400 text-[10px] font-bold rounded-full border border-violet-500/30">NEW</span>
                        </h3>
                        <p class="text-slate-500 text-xs mt-1">Variations generated from your images.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button id="clearRegenerationsBtn" type="button" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md bg-[#020617] hover:bg-red-500/20 text-xs text-slate-400 hover:text-red-400 border border-[#1f2937] hover:border-red-500/30 transition">
                            <span class="material-symbols-outlined text-sm">delete_sweep</span>
                            <span>Clear</span>
                        </button>
                        <button id="toggleRegenerationsBtn" type="button" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-md bg-[#020617] hover:bg-[#111827] text-xs text-slate-200 border border-[#1f2937] transition">
                            <span class="material-symbols-outlined text-sm text-violet-400">auto_awesome</span>
                            <span>Hide</span>
                        </button>
                    </div>
                </div>
                <div id="regenerationsGridSection" class="mt-3 space-y-2 select-none">
                    <div id="regenerationsGrid" class="grid grid-cols-4 xl:grid-cols-6 gap-1.5 min-h-[24px]">
                        <!-- Regenerated images will appear here -->
                    </div>
                </div>
            </section>

            <!-- Recent Images Gallery (collapsible) -->
            <section class="mt-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-white text-sm font-semibold tracking-wide uppercase">Your Gallery</h3>
                        <p class="text-slate-500 text-xs mt-1">Browse images you've generated with this tool.</p>
                    </div>
                    <button id="toggleImagesBtn" type="button" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-md bg-[#020617] hover:bg-[#111827] text-xs text-slate-200 border border-[#1f2937] transition">
                        <span class="material-symbols-outlined text-sm text-sky-400">photo_library</span>
                        <span>Show gallery</span>
                    </button>
                </div>
                <div id="toolImagesSection" class="mt-3 space-y-2 hidden select-none">
                    <!-- Loading State -->
                    <div id="galleryLoadingState" class="hidden py-8 flex flex-col items-center justify-center gap-3">
                        <div class="relative w-12 h-12">
                            <div class="absolute inset-0 border-4 border-slate-700/30 rounded-full"></div>
                            <div class="absolute inset-0 border-4 border-primary border-t-transparent rounded-full animate-spin"></div>
                        </div>
                        <p class="text-slate-500 text-xs">Loading gallery...</p>
                    </div>
                    <div id="toolImagesGrid" class="grid grid-cols-4 xl:grid-cols-6 gap-1.5 min-h-[24px]">
                        <!-- Thumbnails will be loaded via AJAX -->
                    </div>
                    <p id="toolImagesEmptyState" class="text-slate-600 text-xs">
                        No images yet for this tool. Generate your first creation above.
                    </p>
                    <div class="flex justify-center gap-2">
                        <button id="loadMoreImagesBtn" type="button" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-md bg-[#020617] hover:bg-[#111827] text-xs text-slate-200 border border-[#334155]/60 transition">
                            <span class="material-symbols-outlined text-sm">unfold_more</span>
                            <span>Show more</span>
                        </button>
                        <button id="showLessImagesBtn" type="button" class="hidden inline-flex items-center gap-1 px-3 py-1.5 rounded-md bg-[#020617] hover:bg-[#111827] text-xs text-slate-200 border border-[#334155]/60 transition">
                            <span class="material-symbols-outlined text-sm">unfold_less</span>
                            <span>Show less</span>
                        </button>
                    </div>
                </div>
            </section>
        </section>
    </main>
</div>

<!-- Back to Top Button -->
<button id="backToTopBtn" class="back-to-top-btn" title="Back to top">
    <span class="material-symbols-outlined">arrow_upward</span>
</button>

<!-- Image Modal (Gallery Style) -->
<div id="imageModal" class="image-modal">
    <button class="modal-close" id="modalClose">
        <span class="material-symbols-outlined">chevron_left</span>
        <span>Back</span>
    </button>
    <button class="modal-nav prev" id="modalPrev">
        <span class="material-symbols-outlined">chevron_left</span>
    </button>
    <button class="modal-nav next" id="modalNext">
        <span class="material-symbols-outlined">chevron_right</span>
    </button>

    <div class="image-modal-content">
        <div class="modal-image-container">
            <img id="modalImage" src="" alt="Generated image" />
            <div class="modal-thumbnails-container">
                <div class="modal-thumbnails-label">RELATED VISIONS</div>
                <div id="modalThumbnails" class="modal-thumbnails"></div>
            </div>
        </div>

        <div class="modal-details">
            <div class="glass-panel rounded-xl p-6">
                <h2 class="text-white text-xl font-bold mb-4">Image Details</h2>

                <!-- Action Buttons (compact with tooltips) -->
                <div class="flex flex-nowrap gap-2 mb-6">
                    <button id="modalDownloadBtn" class="modal-action-btn group" title="Download">
                        <span class="material-symbols-outlined text-sm text-emerald-400 group-hover:text-emerald-300">download</span>
                        <span id="modalDownloadCount" class="text-[10px] ml-1 text-emerald-300 group-hover:text-emerald-200">0</span>
                    </button>
                    <button id="modalShareBtn" class="modal-action-btn group" title="Share">
                        <span class="material-symbols-outlined text-sm text-sky-400 group-hover:text-sky-300">share</span>
                    </button>
                    <button id="modalFavoriteBtn" class="modal-action-btn group" title="Favorite">
                        <span class="material-symbols-outlined text-sm text-amber-300 group-hover:text-amber-200">star</span>
                        <span id="modalFavoriteCount" class="text-[10px] ml-1 text-amber-200 group-hover:text-amber-100">0</span>
                    </button>
                    <button id="modalOpenFullBtn" class="modal-action-btn group" title="Open full image">
                        <span class="material-symbols-outlined text-sm text-violet-300 group-hover:text-violet-200">fullscreen</span>
                    </button>
                    <button id="modalUseInGeneratorBtn" class="modal-action-btn group" title="Use in generator">
                        <span class="material-symbols-outlined text-sm text-primary group-hover:text-primary/80">auto_awesome</span>
                    </button>
                    <button id="modalCanvasBtn" class="modal-action-btn group" title="Open in canvas">
                        <span class="material-symbols-outlined text-sm text-rose-300 group-hover:text-rose-200">brush</span>
                    </button>
                </div>

                <!-- Prompt -->
                <div class="modal-details-section">
                    <div class="modal-details-heading">
                        <span>PROMPT</span>
                    </div>
                    <div class="flex items-start gap-2">
                        <p id="modalPrompt" class="neural-description flex-1" style="max-height: 150px; overflow-y: auto; word-break: break-word;"></p>
                        <button id="modalCopyPromptIcon" class="flex-shrink-0 p-2 text-white/60 hover:text-white hover:bg-white/10 rounded-lg transition-all" title="Copy prompt">
                            <span class="material-symbols-outlined text-lg">content_copy</span>
                        </button>
                    </div>
                </div>

                <!-- Negative Prompt -->
                <div class="modal-details-section" id="modalNegativePromptSection" style="display: none;">
                    <div class="modal-details-heading">
                        <span>NEGATIVE PROMPT</span>
                    </div>
                    <p id="modalNegativePrompt" class="neural-description" style="max-height: 100px; overflow-y: auto; word-break: break-word;"></p>
                </div>

                <!-- Model Info -->
                <div class="modal-details-section">
                    <div class="modal-details-heading">
                        <span>MODEL</span>
                    </div>
                    <p id="modalModel" class="technical-value"></p>
                </div>

                <!-- Provider Info -->
                <div class="modal-details-section" id="modalProviderSection" style="display: none;">
                    <div class="modal-details-heading">
                        <span>PROVIDER</span>
                    </div>
                    <p id="modalProvider" class="technical-value"></p>
                </div>

                <!-- Generation Parameters -->
                <div class="modal-details-section">
                    <div class="modal-details-heading">
                        <span>GENERATION PARAMETERS</span>
                    </div>
                    <div id="modalParamsGrid" class="technical-grid">
                        <!-- Parameters will be populated by JavaScript -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Fullscreen Image Viewer -->
<div id="fullscreenViewer" class="fullscreen-viewer">
    <button id="fullscreenClose" class="fullscreen-close" aria-label="Close fullscreen">
        <span class="material-symbols-outlined">close</span>
    </button>
    <img id="fullscreenImage" src="" alt="Fullscreen image" class="fullscreen-image">
</div>

<!-- Save as Example Modal -->
<div id="saveExampleModal" class="fixed inset-0 z-[200] hidden">
    <!-- Backdrop -->
    <div id="saveExampleBackdrop" class="absolute inset-0 bg-black/60 backdrop-blur-sm"></div>

    <!-- Modal Panel -->
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="bg-[#0f172a] border border-[#1e293b] rounded-2xl shadow-2xl w-full max-w-md">
            <!-- Header -->
            <div class="flex items-center justify-between p-5 border-b border-[#1e293b]">
                <h3 class="text-white text-base font-semibold flex items-center gap-2">
                    <span class="material-symbols-outlined text-amber-400">bookmark_add</span>
                    Save as Example
                </h3>
                <button id="closeSaveExampleModal" class="p-1.5 hover:bg-[#1e293b] rounded-lg transition-colors">
                    <span class="material-symbols-outlined text-slate-400 text-lg">close</span>
                </button>
            </div>

            <!-- Body -->
            <div class="p-5 space-y-4">
                <div>
                    <label for="exampleTitle" class="block text-slate-300 text-xs font-medium mb-2">Example Title *</label>
                    <input type="text" id="exampleTitle" class="w-full bg-[#1e293b]/30 border border-[#334155]/50 rounded-lg text-white text-sm px-3 py-2.5 focus:ring-1 focus:ring-primary/50 focus:border-primary/50 placeholder-slate-500 transition-all" placeholder="e.g., Vibrant Sunset Landscape" maxlength="255">
                </div>

                <div class="bg-[#1e293b]/20 border border-[#334155]/30 rounded-lg p-3">
                    <p class="text-slate-400 text-xs">This will save the current generation settings and result image as an example that users can load and learn from.</p>
                </div>
            </div>

            <!-- Footer -->
            <div class="flex items-center justify-end gap-2 p-5 border-t border-[#1e293b]">
                <button id="cancelSaveExample" class="px-4 py-2 text-slate-400 hover:text-white text-sm font-medium transition-colors">
                    Cancel
                </button>
                <button id="confirmSaveExample" class="px-4 py-2 bg-primary hover:bg-primary/90 text-white text-sm font-semibold rounded-lg transition-all shadow-lg shadow-primary/20 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-base">save</span>
                    <span>Save Example</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Regenerate Offcanvas Modal -->
<div id="regenerateOffcanvas" class="fixed inset-0 z-[200] hidden">
    <!-- Backdrop -->
    <div id="regenerateBackdrop" class="absolute inset-0 bg-black/60 backdrop-blur-sm"></div>

    <!-- Offcanvas Panel -->
    <div class="absolute right-0 top-0 h-full w-full max-w-md bg-[#0f172a] border-l border-[#1e293b] shadow-2xl transform translate-x-full transition-transform duration-300 ease-out flex flex-col" id="regeneratePanel">
        <!-- Header -->
        <div class="flex items-center justify-between px-4 py-3 border-b border-[#1e293b]">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-xl">autorenew</span>
                <h3 class="text-white text-base font-semibold">Regenerate Variations</h3>
            </div>
            <button id="closeRegenerateOffcanvas" class="p-1.5 hover:bg-[#1e293b] rounded-lg transition-colors">
                <span class="material-symbols-outlined text-slate-400 text-lg">close</span>
            </button>
        </div>

        <!-- Content -->
        <div class="p-4 overflow-y-auto custom-scrollbar flex-1">
            <!-- Source Image Preview -->
            <div class="mb-3">
                <label class="block mb-1.5">
                    <span class="text-slate-400 text-[11px] font-semibold uppercase tracking-[0.1em]">Source Image</span>
                </label>
                <div class="relative rounded-lg overflow-hidden border border-[#334155]/50 bg-[#1e293b]/30">
                    <img id="regenerateSourceImage" src="" alt="Source image" class="w-full h-32 object-contain">
                </div>
            </div>

            <!-- Modification Prompt -->
            <div class="mb-3">
                <label class="block mb-1.5">
                    <span class="text-slate-400 text-[11px] font-semibold uppercase tracking-[0.1em]">Modification Prompt</span>
                </label>
                <textarea id="regeneratePrompt" rows="2" class="w-full bg-[#1e293b]/30 border border-[#334155]/50 rounded-lg text-white text-xs px-3 py-2 focus:ring-1 focus:ring-primary/50 focus:border-primary/50 placeholder-slate-500 transition-all resize-none hover:border-[#334155]" placeholder="Describe changes (e.g., 'make it more vibrant')..."></textarea>
            </div>

            <!-- Number of Variations (moved just below prompt) -->
            <div class="mb-3">
                <label class="block mb-1.5">
                    <span class="text-slate-400 text-[11px] font-semibold uppercase tracking-[0.1em]">Variations</span>
                </label>
                <div class="flex gap-2">
                    <button type="button" class="variation-count-btn flex-1 py-2 rounded-lg border border-[#334155]/50 text-white text-xs font-medium hover:border-primary hover:bg-primary/10 transition-all active" data-count="1">
                        1
                    </button>
                    <button type="button" class="variation-count-btn flex-1 py-2 rounded-lg border border-[#334155]/50 text-white text-xs font-medium hover:border-primary hover:bg-primary/10 transition-all" data-count="2">
                        2
                    </button>
                    <button type="button" class="variation-count-btn flex-1 py-2 rounded-lg border border-[#334155]/50 text-white text-xs font-medium hover:border-primary hover:bg-primary/10 transition-all" data-count="3">
                        3
                    </button>
                </div>
                <input type="hidden" id="regenerateCount" value="1">
                <p id="regenerateImageCountLabel" class="text-slate-500 text-[10px] mt-1">
                    1 image will be generated.
                </p>
            </div>

            <!-- Modification Options -->
            <div class="mb-3">
                <label class="block mb-1.5">
                    <span class="text-slate-400 text-[11px] font-semibold uppercase tracking-[0.1em]">Options</span>
                </label>
                <div class="space-y-2">
                    <label class="flex items-center gap-2 p-2 bg-[#1e293b]/30 border border-[#334155]/50 rounded-lg hover:border-[#334155] cursor-pointer transition-all group">
                        <input type="checkbox" id="optLayoutChange" class="w-3.5 h-3.5 rounded border-[#334155] bg-[#1e293b] text-primary focus:ring-primary/50 focus:ring-offset-0">
                        <div class="flex-1">
                            <span class="text-white text-xs font-medium">Layout Change</span>
                        </div>
                        <span class="material-symbols-outlined text-slate-500 group-hover:text-primary text-base">grid_view</span>
                    </label>

                    <label class="flex items-center gap-2 p-2 bg-[#1e293b]/30 border border-[#334155]/50 rounded-lg hover:border-[#334155] cursor-pointer transition-all group">
                        <input type="checkbox" id="optStyleChange" class="w-3.5 h-3.5 rounded border-[#334155] bg-[#1e293b] text-primary focus:ring-primary/50 focus:ring-offset-0">
                        <div class="flex-1">
                            <span class="text-white text-xs font-medium">Style Change</span>
                        </div>
                        <span class="material-symbols-outlined text-slate-500 group-hover:text-primary text-base">palette</span>
                    </label>

                    <label class="flex items-center gap-2 p-2 bg-[#1e293b]/30 border border-[#334155]/50 rounded-lg hover:border-[#334155] cursor-pointer transition-all group">
                        <input type="checkbox" id="optColorChange" class="w-3.5 h-3.5 rounded border-[#334155] bg-[#1e293b] text-primary focus:ring-primary/50 focus:ring-offset-0">
                        <div class="flex-1">
                            <span class="text-white text-xs font-medium">Color Adjustment</span>
                        </div>
                        <span class="material-symbols-outlined text-slate-500 group-hover:text-primary text-base">colorize</span>
                    </label>

                    <label class="flex items-center gap-2 p-2 bg-[#1e293b]/30 border border-[#334155]/50 rounded-lg hover:border-[#334155] cursor-pointer transition-all group">
                        <input type="checkbox" id="optLightingChange" class="w-3.5 h-3.5 rounded border-[#334155] bg-[#1e293b] text-primary focus:ring-primary/50 focus:ring-offset-0">
                        <div class="flex-1">
                            <span class="text-white text-xs font-medium">Lighting Change</span>
                        </div>
                        <span class="material-symbols-outlined text-slate-500 group-hover:text-primary text-base">light_mode</span>
                    </label>

                    <label class="flex items-center gap-2 p-2 bg-[#1e293b]/30 border border-[#334155]/50 rounded-lg hover:border-[#334155] cursor-pointer transition-all group">
                        <input type="checkbox" id="optDetailEnhance" class="w-3.5 h-3.5 rounded border-[#334155] bg-[#1e293b] text-primary focus:ring-primary/50 focus:ring-offset-0">
                        <div class="flex-1">
                            <span class="text-white text-xs font-medium">Detail Enhancement</span>
                        </div>
                        <span class="material-symbols-outlined text-slate-500 group-hover:text-primary text-base">auto_fix_high</span>
                    </label>
                </div>
            </div>

            <!-- Results Preview -->
            <div id="regenerateResultsSection" class="hidden mt-2">
                <label class="block mb-1.5">
                    <span class="text-slate-400 text-[11px] font-semibold uppercase tracking-[0.1em]">Generated Variations</span>
                </label>
                <div id="regenerateResultsGrid" class="grid grid-cols-3 gap-2 max-h-48 overflow-y-auto custom-scrollbar pr-1">
                    <!-- Results will be populated here -->
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="px-4 py-3 border-t border-[#1e293b] bg-[#0f172a]">
            <button id="regenerateSubmitBtn" class="w-full bg-primary hover:bg-primary/90 py-2.5 rounded-lg flex items-center justify-center gap-2 group transition-all shadow-lg shadow-primary/20">
                <span class="regenerate-icon material-symbols-outlined text-white text-lg group-hover:rotate-180 transition-transform duration-500">autorenew</span>
                <span class="text-white text-xs font-bold tracking-wide uppercase">Generate Variations</span>
            </button>
            <p id="regenerateCreditsDisplay" class="text-center text-[9px] text-slate-500 mt-2 uppercase tracking-wider">2 credits per variation</p>
        </div>
    </div>
</div>

<style>
    .variation-count-btn.active {
        border-color: rgb(19, 91, 236);
        background-color: rgba(19, 91, 236, 0.1);
    }
    #regeneratePanel.open {
        transform: translateX(0);
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        // Toggle this to true to use demo regeneration (no credits / API calls).
        // Set to false to use the real regeneration pipeline that saves to DB and uses credits.
        const REGENERATE_DEMO_MODE = false;
        const workspaceModal = document.getElementById('workspaceModal');
        const closeWorkspace = document.getElementById('closeWorkspace');
        const workspaceLayout = document.getElementById('workspaceLayout');
        const workspaceSidebar = document.getElementById('workspaceSidebar');
        const workspacePreview = document.getElementById('workspacePreview');
        const toggleSidebarBtn = document.getElementById('toggleSidebarBtn');
        const toolOpenBtns = document.querySelectorAll('.tool-open-btn');
        const filterBtns = document.querySelectorAll('.filter-btn');
        const toolCards = document.querySelectorAll('.tool-card');

        // Sidebar collapse helpers
        function setSidebarCollapsed(collapsed) {
            if (!workspaceLayout || !toggleSidebarBtn) return;

            if (collapsed) {
                workspaceLayout.classList.add('sidebar-collapsed');
            } else {
                workspaceLayout.classList.remove('sidebar-collapsed');
            }

            const icon = toggleSidebarBtn.querySelector('span[data-role="icon"]');
            const label = toggleSidebarBtn.querySelector('span[data-role="label"]');

            if (collapsed) {
                toggleSidebarBtn.title = 'Expand sidebar';
                if (icon) icon.textContent = 'chevron_right';
                if (label) label.textContent = 'Show sidebar';
            } else {
                toggleSidebarBtn.title = 'Collapse sidebar';
                if (icon) icon.textContent = 'chevron_left';
                if (label) label.textContent = 'Hide sidebar';
            }
        }

        // Initialize sidebar from saved preference
        if (workspaceLayout && toggleSidebarBtn) {
            const savedSidebarState = localStorage.getItem('visualToolsSidebarCollapsed');
            const initiallyCollapsed = savedSidebarState === '1';
            setSidebarCollapsed(initiallyCollapsed);

            toggleSidebarBtn.addEventListener('click', () => {
                const currentlyCollapsed = workspaceLayout.classList.contains('sidebar-collapsed');
                const nextState = !currentlyCollapsed;
                setSidebarCollapsed(nextState);
                try {
                    localStorage.setItem('visualToolsSidebarCollapsed', nextState ? '1' : '0');
                } catch (e) {
                    // Ignore storage errors (e.g., private mode)
                    console.warn('Unable to persist sidebar state', e);
                }
            });
        }

        // Hero section prompt redirect to image generator
        const heroPromptInput = document.getElementById('heroPromptInput');
        const heroGenerateBtn = document.getElementById('heroGenerateBtn');

        function redirectToImageGenerator() {
            const prompt = heroPromptInput.value.trim();
            if (prompt) {
                const url = new URL('', window.location.origin);
                url.searchParams.set('prompt', prompt);
                url.searchParams.set('autoGenerate', '1');
                window.location.href = url.toString();
            } else {
                // If no prompt, just redirect to the page
                window.location.href = '';
            }
        }

        heroGenerateBtn.addEventListener('click', redirectToImageGenerator);
        heroPromptInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                redirectToImageGenerator();
            }
        });
        // Old reference image handlers removed - now using dynamic image uploads
        const generateBtn = document.getElementById('generateBtn');
        const workspacePrompt = document.getElementById('workspacePrompt');
        const prefixText = document.getElementById('prefixText');
        
        // Auto-resize textarea functionality
        function autoResizeTextarea(textarea) {
            if (!textarea) return;
            textarea.style.height = 'auto';
            const scrollHeight = textarea.scrollHeight;
            const minHeight = 48; // 3rem = 48px
            const maxHeight = 192; // 12rem = 192px
            textarea.style.height = Math.min(Math.max(scrollHeight, minHeight), maxHeight) + 'px';
        }
        
        if (prefixText) {
            // Auto-resize on input
            prefixText.addEventListener('input', () => {
                autoResizeTextarea(prefixText);
            });
            
            // Auto-resize on load (in case there's initial content)
            setTimeout(() => autoResizeTextarea(prefixText), 100);
        }
        
        const workspaceToolName = document.getElementById('workspaceToolName');
        const workspaceBreadcrumb = document.getElementById('workspaceBreadcrumb');
        const generatedImage = document.getElementById('generatedImage');
        const awaitingState = document.getElementById('awaitingState');
        const shimmerPlaceholder = document.getElementById('shimmerPlaceholder');
        const generationLoader = document.getElementById('generationLoader');
        const downloadBtn = document.getElementById('downloadBtn');
        const shareBtn = document.getElementById('shareBtn');
        const deleteBtn = document.getElementById('deleteBtn');
        const regenerateBtn = document.getElementById('regenerateBtn');
        const regenerateOffcanvas = document.getElementById('regenerateOffcanvas');
        const regeneratePanel = document.getElementById('regeneratePanel');
        const regenerateBackdrop = document.getElementById('regenerateBackdrop');
        const closeRegenerateOffcanvas = document.getElementById('closeRegenerateOffcanvas');
        const regenerateSourceImage = document.getElementById('regenerateSourceImage');
        const regeneratePrompt = document.getElementById('regeneratePrompt');
        const optLayoutChange = document.getElementById('optLayoutChange');
        const optStyleChange = document.getElementById('optStyleChange');
        const optColorChange = document.getElementById('optColorChange');
        const optLightingChange = document.getElementById('optLightingChange');
        const optDetailEnhance = document.getElementById('optDetailEnhance');
        const regenerateCountInput = document.getElementById('regenerateCount');
        const regenerateResultsSection = document.getElementById('regenerateResultsSection');
        const regenerateResultsGrid = document.getElementById('regenerateResultsGrid');
        const regenerateSubmitBtn = document.getElementById('regenerateSubmitBtn');
        const regenerateCreditsDisplay = document.getElementById('regenerateCreditsDisplay');
        const regenerateImageCountLabel = document.getElementById('regenerateImageCountLabel');
        const variationCountButtons = document.querySelectorAll('.variation-count-btn');

        // Build tool data map from database
        const toolsData = @json($toolsData ?? []);

        // Store last generated image data from database for modal display
        let lastGeneratedImageData = null;

        // Reset Tool Button
        const resetToolBtn = document.getElementById('resetToolBtn');

        // Optimize Prompt Button
        const optimizePromptBtn = document.getElementById('optimizePromptBtn');
        const optimizeLoader = document.getElementById('optimizeLoader');

        if (optimizePromptBtn) {
            optimizePromptBtn.addEventListener('click', async () => {
                const currentPrompt = prefixText.value.trim();

                if (!currentPrompt) {
                    alert('Please enter a prompt first');
                    return;
                }

                // Show loading state
                optimizePromptBtn.disabled = true;
                optimizeLoader.classList.remove('hidden');
                const btnText = optimizePromptBtn.querySelector('span:last-child');
                const originalText = btnText.textContent;
                btnText.textContent = 'Optimizing...';

                try {
                    const response = await fetch('{{ route('tools.rephrase') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            prompt: currentPrompt
                        })
                    });

                    const data = await response.json();

                    if (response.ok && data.rephrased) {
                        // Update textarea with optimized prompt
                        prefixText.value = data.rephrased;
                        autoResizeTextarea(prefixText);

                        // Optional: Show success feedback
                        btnText.textContent = 'Optimized!';
                        setTimeout(() => {
                            btnText.textContent = originalText;
                        }, 2000);
                    } else {
                        alert(data.message || 'Failed to optimize prompt');
                        btnText.textContent = originalText;
                    }
                } catch (error) {
                    console.error('Error optimizing prompt:', error);
                    alert('Error optimizing prompt. Please try again.');
                    btnText.textContent = originalText;
                } finally {
                    optimizePromptBtn.disabled = false;
                    optimizeLoader.classList.add('hidden');
                }
            });
        }

        // Reset Tool Button Handler
        if (resetToolBtn) {
            resetToolBtn.addEventListener('click', () => {
                if (!confirm('Are you sure you want to reset all parameters to default?')) {
                    return;
                }

                // Clear prompt
                prefixText.value = '';

                // Clear all image uploads
                const imageInputs = document.querySelectorAll('.image-file-input');
                const imagePreviews = document.querySelectorAll('.image-preview-thumbnail');

                imageInputs.forEach(input => {
                    input.value = '';
                });

                imagePreviews.forEach(preview => {
                    preview.classList.add('hidden');
                    const img = preview.querySelector('img');
                    if (img) img.src = '';
                });

                // Reset all feature inputs to their default values
                const toolSlug = workspaceModal.dataset.toolSlug;
                const tool = toolsData[toolSlug];

                if (tool && tool.features) {
                    tool.features.forEach((feature, index) => {
                        const featureInput = document.querySelector(`[data-feature-name="${feature.name}"]`);
                        if (featureInput && feature.default !== undefined) {
                            featureInput.value = feature.default;
                        }
                    });
                }

                // Clear generated image
                generatedImage.classList.add('hidden');
                generatedImage.src = '';
                awaitingState.classList.remove('hidden');

                // Hide action buttons
                downloadBtn.classList.add('hidden');
                shareBtn.classList.add('hidden');
                regenerateBtn.classList.add('hidden');
                deleteBtn.classList.add('hidden');

                // Show success feedback
                const resetIcon = resetToolBtn.querySelector('.material-symbols-outlined');
                resetIcon.classList.add('text-green-400');
                setTimeout(() => {
                    resetIcon.classList.remove('text-green-400');
                }, 1000);
            });
        }

        // Function to show image preview in modal
        function showImagePreviewModal(imageSrc, title = 'Image Preview') {
            const modal = document.createElement('div');
            modal.className = 'fixed inset-0 z-[300] bg-black/90 backdrop-blur-sm flex items-center justify-center p-4';
            modal.innerHTML = `
                <div class="relative max-w-4xl max-h-[90vh] flex flex-col">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-white text-lg font-semibold">${title}</h3>
                        <button class="close-modal p-2 hover:bg-white/10 rounded-lg transition-colors">
                            <span class="material-symbols-outlined text-white">close</span>
                        </button>
                    </div>
                    <img src="${imageSrc}" alt="${title}" class="max-w-full max-h-[80vh] object-contain rounded-lg">
                </div>
            `;
            document.body.appendChild(modal);

            const closeBtn = modal.querySelector('.close-modal');
            const closeModal = () => {
                modal.remove();
            };
            closeBtn.addEventListener('click', closeModal);
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeModal();
            });
        }

        // Function to populate image upload fields
        function populateImageUploads(imageUploads) {
            const container = document.getElementById('imageUploadsSection');
            container.innerHTML = '';
            
            if (imageUploads.length === 0) {
                container.style.display = 'none';
                return;
            }
            
            container.style.display = 'block';
            
            // Create grid container
            const gridContainer = document.createElement('div');
            gridContainer.className = 'image-uploads-grid';
            container.appendChild(gridContainer);
            
            imageUploads.forEach((upload, index) => {
                const uploadId = `imageUpload_${index}`;
                const previewId = `imagePreview_${index}`;
                const requiredText = upload.required ? '<span class="text-red-500">*</span>' : '';
                
                const uploadHtml = `
                    <div data-upload-container="${upload.name}">
                        <label class="block mb-0.5">
                            <span class="text-slate-400 text-xs font-semibold uppercase tracking-[0.1em] flex items-center gap-1">
                                ${upload.label || upload.name || 'Reference Image'}
                                ${upload.required ? '<span class="text-red-400 text-[11px]">*</span>' : ''}
                            </span>
                        </label>
                        <div class="flex gap-1.5">
                            <div class="image-dropzone flex-1 relative flex items-center gap-1.5 rounded-md border-2 border-dashed border-[#334155]/50 px-2.5 py-1.5 bg-[#1e293b]/20 hover:border-primary/50 hover:bg-[#1e293b]/40 transition-all group cursor-pointer" data-upload-name="${upload.name}">
                                <input type="file" accept="image/*" class="hidden image-file-input" data-upload-name="${upload.name}" id="${uploadId}">
                                <div class="size-6 rounded-md bg-[#1e293b] flex items-center justify-center group-hover:bg-[#334155] transition-colors border border-[#334155]/50 flex-shrink-0">
                                    <span class="material-symbols-outlined text-slate-400 text-base">image</span>
                                </div>
                                <div class="flex flex-col items-start gap-0 flex-1 min-w-0">
                                    <p class="text-white text-xs font-medium truncate w-full">Upload</p>
                                    ${upload.max_size ? `<p class="text-slate-500 text-[11px]">Max: ${(upload.max_size / 1024 / 1024).toFixed(0)}MB</p>` : '<p class="text-slate-500 text-[11px]">Click</p>'}
                                </div>
                            </div>
                            <div class="image-preview-thumbnail hidden rounded-md overflow-hidden border-2 border-primary/50 shadow-lg cursor-pointer hover:border-primary transition-all flex-shrink-0" id="${previewId}" style="width: 65px; height: 65px;">
                                <img src="" alt="Preview" class="w-full h-full object-cover">
                            </div>
                        </div>
                    </div>
                `;
                
                gridContainer.insertAdjacentHTML('beforeend', uploadHtml);

                // Setup event handlers for this upload
                const uploadContainer = container.querySelector(`[data-upload-container="${upload.name}"]`);
                const dropzone = uploadContainer.querySelector('.image-dropzone');
                const fileInput = document.getElementById(uploadId);
                const preview = document.getElementById(previewId);
                const previewImg = preview.querySelector('img');

                dropzone.addEventListener('click', () => fileInput.click());

                // Add click handler to preview to show in modal
                preview.addEventListener('click', (e) => {
                    e.stopPropagation();
                    if (previewImg.src) {
                        showImagePreviewModal(previewImg.src, upload.label || upload.name);
                    }
                });

                fileInput.addEventListener('change', (e) => {
                    const file = e.target.files[0];
                    if (file) {
                        if (upload.max_size && file.size > upload.max_size) {
                            alert(`File size exceeds maximum allowed size of ${(upload.max_size / 1024 / 1024).toFixed(2)} MB`);
                            fileInput.value = '';
                            return;
                        }
                        const reader = new FileReader();
                        reader.onload = (event) => {
                            previewImg.src = event.target.result;
                            preview.classList.remove('hidden');
                        };
                        reader.readAsDataURL(file);
                    }
                });

                // Drag and drop
                dropzone.addEventListener('dragover', (e) => {
                    e.preventDefault();
                    dropzone.classList.add('border-primary');
                });
                dropzone.addEventListener('dragleave', () => {
                    dropzone.classList.remove('border-primary');
                });
                dropzone.addEventListener('drop', (e) => {
                    e.preventDefault();
                    dropzone.classList.remove('border-primary');
                    const file = e.dataTransfer.files[0];
                    if (file && file.type.startsWith('image/')) {
                        if (upload.max_size && file.size > upload.max_size) {
                            alert(`File size exceeds maximum allowed size of ${(upload.max_size / 1024 / 1024).toFixed(2)} MB`);
                            return;
                        }
                        fileInput.files = e.dataTransfer.files;
                        const reader = new FileReader();
                        reader.onload = (event) => {
                            previewImg.src = event.target.result;
                            preview.classList.remove('hidden');
                        };
                        reader.readAsDataURL(file);
                    }
                });
            });
        }

        // Function to populate feature fields
        function populateFeatures(features) {
            const container = document.getElementById('featuresSection');
            container.innerHTML = '';

            if (features.length === 0) {
                container.style.display = 'none';
                return;
            }

            container.style.display = 'block';

            // Add section header
            const headerHtml = `
                <div class="mb-1.5">
                    <h3 class="text-slate-400 text-xs font-semibold uppercase tracking-[0.1em]">Parameters</h3>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', headerHtml);

            // Create grid container
            const gridContainer = document.createElement('div');
            gridContainer.className = 'features-grid';
            container.appendChild(gridContainer);

            features.forEach((feature, index) => {
                const featureId = `feature_${feature.name}_${index}`;
                let featureHtml = '';

                if (feature.type === 'select' && feature.options) {
                    featureHtml = `
                        <div class="feature-item">
                            <label class="block mb-0.5">
                                <span class="text-slate-500 text-[11px] font-medium">${feature.label || feature.name}</span>
                            </label>
                            <div class="relative">
                                <select id="${featureId}" name="features[${feature.name}]" class="w-full appearance-none bg-[#1e293b]/30 border border-[#334155]/50 rounded-md px-2 py-1 pr-7 text-sm text-white focus:ring-1 focus:ring-primary/50 focus:border-primary/50 cursor-pointer transition-all hover:border-[#334155] feature-input" data-feature-name="${feature.name}">
                                    ${feature.options.map(opt =>
                                        `<option value="${opt}" ${opt === feature.default ? 'selected' : ''}>${opt}</option>`
                                    ).join('')}
                                </select>
                                <span class="absolute right-1.5 top-1/2 -translate-y-1/2 material-symbols-outlined text-slate-500 text-sm pointer-events-none">expand_more</span>
                            </div>
                        </div>
                    `;
                } else if (feature.type === 'number') {
                    featureHtml = `
                        <div class="feature-item">
                            <label class="block mb-0.5">
                                <span class="text-slate-500 text-[11px] font-medium">${feature.label || feature.name}</span>
                            </label>
                            <input type="number" id="${featureId}" name="features[${feature.name}]" value="${feature.default || ''}" class="w-full bg-[#1e293b]/30 border border-[#334155]/50 rounded-md px-2 py-1 text-sm text-white focus:ring-1 focus:ring-primary/50 focus:border-primary/50 transition-all hover:border-[#334155] feature-input" data-feature-name="${feature.name}">
                        </div>
                    `;
                } else {
                    // Text input
                    featureHtml = `
                        <div class="feature-item">
                            <label class="block mb-0.5">
                                <span class="text-slate-500 text-[11px] font-medium">${feature.label || feature.name}</span>
                            </label>
                            <input type="text" id="${featureId}" name="features[${feature.name}]" value="${feature.default || ''}" class="w-full bg-[#1e293b]/30 border border-[#334155]/50 rounded-md px-2 py-1 text-sm text-white focus:ring-1 focus:ring-primary/50 focus:border-primary/50 transition-all hover:border-[#334155] feature-input" data-feature-name="${feature.name}">
                        </div>
                    `;
                }

                gridContainer.insertAdjacentHTML('beforeend', featureHtml);
            });
        }

        // Open workspace when tool card is clicked (anywhere on the card)
        toolCards.forEach(card => {
            card.style.cursor = 'pointer';
            card.addEventListener('click', (e) => {
                const toolSlug = card.dataset.tool;
                const tool = toolsData[toolSlug];

                if (tool) {
                    workspaceToolName.textContent = tool.name;
                    workspaceBreadcrumb.textContent = tool.name;

                    // Clear all previous state from examples
                    // Clear prompt
                    prefixText.value = '';
                    autoResizeTextarea(prefixText);
                    
                    // Clear generated image and show awaiting state
                    if (generatedImage) {
                        generatedImage.classList.add('hidden');
                        generatedImage.src = '';
                    }
                    if (awaitingState) {
                        awaitingState.classList.remove('hidden');
                    }
                    if (generationLoader) {
                        generationLoader.classList.remove('active');
                    }
                    
                    // Hide action buttons
                    if (downloadBtn) downloadBtn.classList.add('hidden');
                    if (shareBtn) shareBtn.classList.add('hidden');
                    if (saveAsExampleBtn) saveAsExampleBtn.classList.add('hidden');
                    if (regenerateBtn) regenerateBtn.classList.add('hidden');
                    if (deleteBtn) deleteBtn.classList.add('hidden');
                    
                    // Clear image previews (from previous examples)
                    document.querySelectorAll('.image-preview-thumbnail').forEach(preview => {
                        const img = preview.querySelector('img');
                        if (img) img.src = '';
                        preview.classList.add('hidden');
                    });
                    
                    // Clear file inputs
                    document.querySelectorAll('.image-file-input').forEach(input => {
                        input.value = '';
                    });

                    // Populate image uploads (this will recreate the upload fields)
                    populateImageUploads(tool.image_uploads || []);

                    // Hide the old prompt section (we're using automatic prompt building now)
                    const promptSection = document.getElementById('promptSection');
                    promptSection.style.display = 'none';

                    // Populate features (this will recreate the feature fields)
                    populateFeatures(tool.features || []);

                    // Update credits display
                    const creditsDisplay = document.getElementById('creditsDisplay');
                    const credits = tool.credits_per_generation || 2;
                    creditsDisplay.textContent = `Costs ${credits} credit${credits !== 1 ? 's' : ''} per generation`;

                    // Store current tool data for generation
                    workspaceModal.dataset.toolId = tool.id;
                    workspaceModal.dataset.toolSlug = tool.slug;
                } else {
                    workspaceToolName.textContent = 'Studio AI';
                    workspaceBreadcrumb.textContent = 'New Tool';
                    // Clear dynamic sections
                    document.getElementById('imageUploadsSection').innerHTML = '';
                    document.getElementById('featuresSection').innerHTML = '';
                }

                // Reset gallery state when switching tools so thumbnails don't leak across tools
                if (typeof onToolChanged === 'function') {
                    onToolChanged();
                }

                // Load examples for this tool after resetting state
                if (tool && typeof loadExamplesForTool === 'function') {
                    loadExamplesForTool(tool.id);
                }

                // Load similar tools
                if (tool && typeof loadSimilarTools === 'function') {
                    loadSimilarTools(tool.slug);
                }

                workspaceModal.classList.add('active');
                document.body.style.overflow = 'hidden';

                // Update URL hash so page refresh stays on this tool
                if (toolSlug) {
                    history.pushState(null, '', `#tool=${toolSlug}`);
                }
            });
        });

        // Close workspace
        closeWorkspace.addEventListener('click', () => {
            workspaceModal.classList.remove('active');
            document.body.style.overflow = '';
            // Remove direct load class if present
            document.body.classList.remove('tool-direct-load');
            // Clear URL hash when closing
            history.pushState(null, '', window.location.pathname + window.location.search);
        });

        // Function to open a tool by slug (used for URL hash handling)
        function openToolBySlug(toolSlug) {
            const tool = toolsData[toolSlug];
            if (!tool) return false;

            workspaceToolName.textContent = tool.name;
            workspaceBreadcrumb.textContent = tool.name;

            // Clear all previous state from examples
            // Clear prompt
            prefixText.value = '';
            autoResizeTextarea(prefixText);
            
            // Clear generated image and show awaiting state
            if (generatedImage) {
                generatedImage.classList.add('hidden');
                generatedImage.src = '';
            }
            if (awaitingState) {
                awaitingState.classList.remove('hidden');
            }
            if (generationLoader) {
                generationLoader.classList.remove('active');
            }
            
            // Hide action buttons
            if (downloadBtn) downloadBtn.classList.add('hidden');
            if (shareBtn) shareBtn.classList.add('hidden');
            if (saveAsExampleBtn) saveAsExampleBtn.classList.add('hidden');
            if (regenerateBtn) regenerateBtn.classList.add('hidden');
            if (deleteBtn) deleteBtn.classList.add('hidden');
            
            // Clear image previews (from previous examples)
            document.querySelectorAll('.image-preview-thumbnail').forEach(preview => {
                const img = preview.querySelector('img');
                if (img) img.src = '';
                preview.classList.add('hidden');
            });
            
            // Clear file inputs
            document.querySelectorAll('.image-file-input').forEach(input => {
                input.value = '';
            });

            // Populate image uploads (this will recreate the upload fields)
            populateImageUploads(tool.image_uploads || []);

            // Hide the old prompt section
            const promptSection = document.getElementById('promptSection');
            promptSection.style.display = 'none';

            // Populate features (this will recreate the feature fields)
            populateFeatures(tool.features || []);

            // Update credits display
            const creditsDisplay = document.getElementById('creditsDisplay');
            const credits = tool.credits_per_generation || 2;
            creditsDisplay.textContent = `Costs ${credits} credit${credits !== 1 ? 's' : ''} per generation`;

            // Store current tool data for generation
            workspaceModal.dataset.toolId = tool.id;
            workspaceModal.dataset.toolSlug = tool.slug;

            // Reset gallery state when opening a tool via URL hash / history
            if (typeof onToolChanged === 'function') {
                onToolChanged();
            }

            // Load examples for this tool after resetting state
            if (typeof loadExamplesForTool === 'function') {
                loadExamplesForTool(tool.id);
            }

            // Load similar tools
            if (typeof loadSimilarTools === 'function') {
                loadSimilarTools(tool.slug);
            }

            workspaceModal.classList.add('active');
            document.body.style.overflow = 'hidden';
            return true;
        }

        // Handle URL hash on page load to restore tool state
        function handleUrlHash() {
            const hash = window.location.hash;
            console.log('Checking URL hash:', hash);
            if (hash && hash.startsWith('#tool=')) {
                const toolSlug = hash.replace('#tool=', '');
                console.log('Opening tool from hash:', toolSlug);
                console.log('Tool data exists?', !!toolsData[toolSlug]);
                const result = openToolBySlug(toolSlug);
                console.log('Tool opened successfully?', result);

                // Remove the direct load class after workspace is loaded
                if (result) {
                    document.body.classList.remove('tool-direct-load');
                }
            }
        }

        // NOTE: handleUrlHash() is called at the end of DOMContentLoaded, after all functions are defined

        // Handle browser back/forward buttons
        window.addEventListener('popstate', () => {
            const hash = window.location.hash;
            if (hash && hash.startsWith('#tool=')) {
                const toolSlug = hash.replace('#tool=', '');
                openToolBySlug(toolSlug);
            } else {
                // No tool hash, close the modal
                workspaceModal.classList.remove('active');
                document.body.style.overflow = '';
                // Remove direct load class if present
                document.body.classList.remove('tool-direct-load');
            }
        });

        // Filter tools
        filterBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const filter = btn.dataset.filter;
                
                filterBtns.forEach(b => {
                    if (b === btn) {
                        b.classList.add('bg-slate-900', 'text-white');
                        b.classList.remove('bg-white', 'text-slate-600');
                    } else {
                        b.classList.remove('bg-slate-900', 'text-white');
                        b.classList.add('bg-white', 'text-slate-600');
                    }
                });

                toolCards.forEach(card => {
                    if (filter === 'all' || card.dataset.category === filter) {
                        card.style.display = '';
                    } else {
                        card.style.display = 'none';
                    }
                });
            });
        });

        // Image upload handlers are now handled dynamically in populateImageUploads()

        // Generate image
        generateBtn.addEventListener('click', async () => {
            const toolSlug = workspaceModal.dataset.toolSlug;
            const tool = toolsData[toolSlug];
            const customPrefixText = prefixText.value.trim();

            // Collect all image uploads
            const uploadedImages = {};
            let hasRequiredImage = true;

            if (tool && tool.image_uploads) {
                tool.image_uploads.forEach(upload => {
                    // Find the file input by its ID or data attribute
                    const input = document.querySelector(`input.image-file-input[data-upload-name="${upload.name}"]`);
                    console.log(`Checking upload: ${upload.name}`, input, input?.files[0]);

                    if (input && input.files && input.files[0]) {
                        uploadedImages[upload.name] = input.files[0];
                        console.log(`✓ Found file for ${upload.name}:`, input.files[0].name);
                    } else if (upload.required) {
                        hasRequiredImage = false;
                        alert(`Please upload ${upload.label || upload.name} (required)`);
                        console.error(`✗ Missing required upload: ${upload.name}`);
                    }
                });
            }

            console.log('Uploaded images:', uploadedImages);

            if (!hasRequiredImage) {
                return;
            }

            // Collect all feature values
            const features = {};
            document.querySelectorAll('.feature-input').forEach(input => {
                const featureName = input.dataset.featureName;
                if (featureName) {
                    features[featureName] = input.value;
                }
            });

            // Show prompt preview in console for debugging
            console.log('Building prompt from:');
            console.log('- Prefix text:', customPrefixText);
            console.log('- Default prompt:', tool.default_prompt);
            console.log('- Features:', features);

            generateBtn.disabled = true;
            generateBtn.querySelector('span:last-child').textContent = 'Generating...';
            awaitingState.classList.add('hidden');
            generationLoader.classList.add('active');
            generatedImage.classList.add('hidden');
            downloadBtn.classList.add('hidden');
            shareBtn.classList.add('hidden');
            if (saveAsExampleBtn) saveAsExampleBtn.classList.add('hidden');
            regenerateBtn.classList.add('hidden');
            deleteBtn.classList.add('hidden');

            try {
                const formData = new FormData();
                formData.append('tool', toolSlug || 'default');
                formData.append('tool_id', workspaceModal.dataset.toolId || '');
                formData.append('prefix_text', customPrefixText);

                // Append all image uploads
                Object.keys(uploadedImages).forEach(key => {
                    formData.append(key, uploadedImages[key]);
                });

                // Append all features as JSON
                formData.append('features', JSON.stringify(features));

                const response = await fetch('{{ route('nano.visual.tools.run') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: formData
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    generatedImage.src = data.image_url;
                    generatedImage.classList.remove('hidden');
                    awaitingState.classList.add('hidden');
                    generationLoader.classList.remove('active');
                    downloadBtn.classList.remove('hidden');
                    shareBtn.classList.remove('hidden');
                    regenerateBtn.classList.remove('hidden');
                    deleteBtn.classList.remove('hidden');

                    // Store the image data from database for modal display
                    if (data.image_data) {
                        lastGeneratedImageData = {
                            imageUrl: data.image_url,
                            id: data.image_data.id,
                            prompt: data.image_data.prompt,
                            model: data.image_data.model,
                            resolution: data.image_data.resolution,
                            downloads: data.image_data.downloads || 0,
                            favorites: data.image_data.favorites || 0,
                            provider: data.image_data.generation_data?.provider || 'Google Gemini',
                            aspect: data.image_data.resolution || '1:1',
                            params: data.image_data.generation_data?.features || {},
                            tool_name: data.image_data.generation_data?.tool_name || '',
                            created_at: data.image_data.created_at
                        };

                        // Collect image upload URLs from previews
                        const imageUploadUrls = {};
                        if (tool && tool.image_uploads) {
                            tool.image_uploads.forEach(upload => {
                                const uploadContainer = document.querySelector(`[data-upload-container="${upload.name}"]`);
                                if (uploadContainer) {
                                    const preview = uploadContainer.querySelector('.image-preview-thumbnail');
                                    const previewImg = preview?.querySelector('img');
                                    // Save both data URLs (from file uploads) and regular URLs
                                    if (previewImg && previewImg.src) {
                                        imageUploadUrls[upload.name] = previewImg.src;
                                    }
                                }
                            });
                        }

                        // Store generation data for "Save as Example" functionality
                        currentGenerationData = {
                            tool_id: workspaceModal.dataset.toolId,
                            prompt: customPrefixText,
                            features: features,
                            image_uploads: Object.keys(imageUploadUrls).length > 0 ? imageUploadUrls : null,
                            result_image_url: data.image_url
                        };

                        // Show "Save as Example" button if it exists (admin only)
                        if (saveAsExampleBtn) {
                            saveAsExampleBtn.classList.remove('hidden');
                        }
                    }

                    // Display AI text response if available
                    if (data.text_response) {
                        console.log('AI Response:', data.text_response);
                        // You can add a UI element to show this text response
                    }

                    // Display grounding sources if available
                    if (data.grounding_sources && data.grounding_sources.length > 0) {
                        console.log('Grounding Sources:', data.grounding_sources);
                        // You can add a UI element to show clickable source links
                    }

                    // Show credits used
                    if (data.credits_used) {
                        console.log('Credits used:', data.credits_used);
                    }
                } else {
                    alert(data.message || 'Failed to generate image');
                    awaitingState.classList.remove('hidden');
                    generationLoader.classList.remove('active');
                }
            } catch (error) {
                console.error(error);
                alert('An error occurred while generating the image.');
                awaitingState.classList.remove('hidden');
                generationLoader.classList.remove('active');
            } finally {
                generateBtn.disabled = false;
                generateBtn.querySelector('span:last-child').textContent = 'Generate Image';
            }
        });

        // Download button
        downloadBtn.addEventListener('click', () => {
            const link = document.createElement('a');
            link.href = generatedImage.src;
            link.download = 'generated-image.jpg';
            link.click();
        });

        // Delete button
        deleteBtn.addEventListener('click', () => {
            generatedImage.classList.add('hidden');
            awaitingState.classList.remove('hidden');
            downloadBtn.classList.add('hidden');
            shareBtn.classList.add('hidden');
            deleteBtn.classList.add('hidden');
            if (saveAsExampleBtn) saveAsExampleBtn.classList.add('hidden');
            regenerateBtn.classList.add('hidden');
            // Clear stored image data
            lastGeneratedImageData = null;
            currentGenerationData = null;
        });

        // =============================================
        // TEST IMAGE FUNCTIONALITY
        // =============================================
        const testImageBtn = document.getElementById('testImageBtn');
        const testImage = document.getElementById('testImage');

        // Load test image when button is clicked
        testImageBtn.addEventListener('click', () => {
            if (!testImage) return;

            // Hide the awaiting state and show the main generated image area
            if (awaitingState) awaitingState.classList.add('hidden');

            const src = testImage.getAttribute('src');
            if (generatedImage && src) {
                generatedImage.src = src;
                generatedImage.classList.remove('hidden');
            }

            // Show toolbar buttons, including Regenerate, so you can test demo flow
            if (downloadBtn) downloadBtn.classList.remove('hidden');
            if (shareBtn) shareBtn.classList.remove('hidden');
            if (regenerateBtn) regenerateBtn.classList.remove('hidden');
            if (deleteBtn) deleteBtn.classList.remove('hidden');

            // Seed lastGeneratedImageData from the test image metadata so
            // regeneration has something to work with.
            const prompt = testImage.dataset.prompt || 'Test image';
            const model = testImage.dataset.model || 'Demo-Model';
            const aspect = testImage.dataset.aspect || '16:9';

            lastGeneratedImageData = {
                imageUrl: src,
                id: 0,
                prompt,
                model,
                resolution: aspect,
                downloads: 0,
                favorites: 0,
                generation_data: {
                    provider: testImage.dataset.provider || 'Demo',
                    demo_source: true,
                },
                created_at: new Date().toISOString(),
            };
        });

        // =============================================
        // REGENERATE OFFCANVAS (VARIATIONS)
        // =============================================

        function closeRegeneratePanel() {
            if (!regenerateOffcanvas || !regeneratePanel) return;
            regeneratePanel.classList.remove('open');
            setTimeout(() => {
                regenerateOffcanvas.classList.add('hidden');
            }, 250);
            document.body.style.overflow = '';
        }

        // Open regenerate panel when toolbar button is clicked
        if (regenerateBtn) {
            regenerateBtn.addEventListener('click', () => {
                // In demo mode, if there is no generated image yet, load a test image
                // so you can open the regeneration panel immediately.
                if ((!lastGeneratedImageData || !lastGeneratedImageData.id || !generatedImage.src) && REGENERATE_DEMO_MODE) {
                    const demoUrl = 'https://picsum.photos/seed/nano-visual-demo-source/1024/576';
                    if (generatedImage) {
                        generatedImage.src = demoUrl;
                        generatedImage.classList.remove('hidden');
                    }
                    if (awaitingState) awaitingState.classList.add('hidden');
                    if (generationLoader) generationLoader.classList.remove('active');
                    if (downloadBtn) downloadBtn.classList.remove('hidden');
                    if (shareBtn) shareBtn.classList.remove('hidden');
                    if (regenerateBtn) regenerateBtn.classList.remove('hidden');
                    if (deleteBtn) deleteBtn.classList.remove('hidden');

                    lastGeneratedImageData = {
                        imageUrl: demoUrl,
                        id: 0,
                        prompt: 'Demo source image',
                        model: 'Demo-Model',
                        resolution: '16:9',
                        downloads: 0,
                        favorites: 0,
                        generation_data: {
                            provider: 'Demo',
                            demo_source: true,
                        },
                        created_at: new Date().toISOString(),
                    };
                }

                if (!lastGeneratedImageData || !generatedImage.src) {
                    alert('Please generate an image with Nano Banana first before creating variations.');
                    return;
                }

                // Reset form state
                if (regeneratePrompt) regeneratePrompt.value = '';
                [optLayoutChange, optStyleChange, optColorChange, optLightingChange, optDetailEnhance].forEach(cb => {
                    if (cb) cb.checked = false;
                });

                if (variationCountButtons && variationCountButtons.length) {
                    variationCountButtons.forEach(btn => btn.classList.remove('active'));
                    const firstBtn = Array.from(variationCountButtons).find(btn => btn.dataset.count === '1') || variationCountButtons[0];
                    if (firstBtn) {
                        firstBtn.classList.add('active');
                    }
                }
                if (regenerateCountInput) regenerateCountInput.value = '1';
                if (regenerateImageCountLabel) {
                    regenerateImageCountLabel.textContent = '1 image will be generated.';
                }

                // Reset results
                if (regenerateResultsGrid) regenerateResultsGrid.innerHTML = '';
                if (regenerateResultsSection) regenerateResultsSection.classList.add('hidden');

                // Set source image preview
                if (regenerateSourceImage) {
                    regenerateSourceImage.src = generatedImage.src;
                }

                // Update credits text using current tool if available
                const toolSlug = workspaceModal.dataset.toolSlug;
                const tool = toolsData[toolSlug];
                if (tool && regenerateCreditsDisplay) {
                    const credits = tool.credits_per_generation || 2;
                    regenerateCreditsDisplay.textContent = `${credits} credit${credits !== 1 ? 's' : ''} per variation (max 3)`;
                }

                regenerateOffcanvas.classList.remove('hidden');
                // Allow transition to apply
                setTimeout(() => {
                    regeneratePanel.classList.add('open');
                }, 10);
                document.body.style.overflow = 'hidden';
            });
        }

        // Close actions
        if (closeRegenerateOffcanvas) {
            closeRegenerateOffcanvas.addEventListener('click', closeRegeneratePanel);
        }
        if (regenerateBackdrop) {
            regenerateBackdrop.addEventListener('click', closeRegeneratePanel);
        }

        // Variation count buttons
        if (variationCountButtons && regenerateCountInput) {
            variationCountButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                    const count = parseInt(btn.dataset.count || '1', 10);
                    variationCountButtons.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    regenerateCountInput.value = String(count);

                    // Update credits text if we know per-variation cost
                    const toolSlug = workspaceModal.dataset.toolSlug;
                    const tool = toolsData[toolSlug];
                    if (tool && regenerateCreditsDisplay) {
                        const credits = tool.credits_per_generation || 2;
                        const total = credits * count;
                        regenerateCreditsDisplay.textContent = `${credits} credit${credits !== 1 ? 's' : ''} per variation • approx ${total} total`;
                    }
                    if (regenerateImageCountLabel) {
                        regenerateImageCountLabel.textContent =
                            `${count} image${count !== 1 ? 's' : ''} will be generated.`;
                    }
                });
            });
        }

        // Submit regenerate request
        if (regenerateSubmitBtn) {
            regenerateSubmitBtn.addEventListener('click', async () => {
                // In demo mode we only require that some image data exists; a real
                // database ID is not needed. In normal mode we still require an ID.
                if (!lastGeneratedImageData || (!REGENERATE_DEMO_MODE && !lastGeneratedImageData.id)) {
                    alert('Missing reference image data for regeneration.');
                    return;
                }

                const count = regenerateCountInput ? parseInt(regenerateCountInput.value || '1', 10) : 1;

                const payload = {
                    image_id: lastGeneratedImageData.id,
                    modification_prompt: regeneratePrompt ? regeneratePrompt.value.trim() : '',
                    layout_change: optLayoutChange ? optLayoutChange.checked : false,
                    style_change: optStyleChange ? optStyleChange.checked : false,
                    color_change: optColorChange ? optColorChange.checked : false,
                    lighting_change: optLightingChange ? optLightingChange.checked : false,
                    detail_enhance: optDetailEnhance ? optDetailEnhance.checked : false,
                    count: Math.max(1, Math.min(3, count || 1)),
                    demo: REGENERATE_DEMO_MODE,
                };

                regenerateSubmitBtn.disabled = true;
                regenerateSubmitBtn.classList.add('regenerate-loading');
                regenerateSubmitBtn.querySelector('span:last-child').textContent = 'Generating...';

                try {
                    const response = await fetch('{{ route('nano.visual.tools.regenerate') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify(payload),
                    });

                    const data = await response.json();

                    if (!response.ok || !data.success) {
                        alert(data.message || 'Failed to regenerate variations.');
                        return;
                    }

                    const images = data.images || [];
                    if (!images.length) {
                        alert('No variations were generated.');
                        return;
                    }

                    // Update main preview with the first variation
                    const first = images[0];
                    if (generatedImage && first.image_url) {
                        generatedImage.src = first.image_url;
                        generatedImage.classList.remove('hidden');
                        awaitingState.classList.add('hidden');
                        generationLoader.classList.remove('active');
                        downloadBtn.classList.remove('hidden');
                        shareBtn.classList.remove('hidden');
                        regenerateBtn.classList.remove('hidden');
                        deleteBtn.classList.remove('hidden');
                    }

                    // Update stored lastGeneratedImageData to the first variant
                    if (first.image_data) {
                        lastGeneratedImageData = {
                            imageUrl: first.image_url,
                            id: first.image_data.id,
                            prompt: first.image_data.prompt,
                            model: first.image_data.model,
                            resolution: first.image_data.resolution,
                            downloads: first.image_data.downloads || 0,
                            favorites: first.image_data.favorites || 0,
                            provider: first.image_data.generation_data?.provider || 'Google Gemini',
                            aspect: first.image_data.resolution || '1:1',
                            params: first.image_data.generation_data?.features || {},
                            tool_name: first.image_data.generation_data?.tool_name || '',
                            created_at: first.image_data.created_at,
                        };
                    }

                    // Render all variations into the offcanvas grid
                    if (regenerateResultsGrid) {
                        regenerateResultsGrid.innerHTML = '';

                        images.forEach((imgData) => {
                            // --- Offcanvas variation tile ---
                            const wrapper = document.createElement('button');
                            wrapper.type = 'button';
                            wrapper.className = 'relative overflow-hidden rounded-md border border-[#1e293b] bg-[#020617] hover:border-primary/60 hover:ring-1 hover:ring-primary/30 transition-all';

                            const img = document.createElement('img');
                            img.src = imgData.image_url;
                            img.alt = imgData.image_data?.prompt || 'Regenerated variation';
                            img.className = 'w-full h-full object-cover';

                            wrapper.appendChild(img);

                            // Clicking a variation sets it as the main preview and updates metadata
                            const applyImageAsMain = () => {
                                if (generatedImage) {
                                    generatedImage.src = imgData.image_url;
                                }
                                if (imgData.image_data) {
                                    lastGeneratedImageData = {
                                        imageUrl: imgData.image_url,
                                        id: imgData.image_data.id,
                                        prompt: imgData.image_data.prompt,
                                        model: imgData.image_data.model,
                                        resolution: imgData.image_data.resolution,
                                        downloads: imgData.image_data.downloads || 0,
                                        favorites: imgData.image_data.favorites || 0,
                                        provider: imgData.image_data.generation_data?.provider || 'Google Gemini',
                                        aspect: imgData.image_data.resolution || '1:1',
                                        params: imgData.image_data.generation_data?.features || {},
                                        tool_name: imgData.image_data.generation_data?.tool_name || '',
                                        created_at: imgData.image_data.created_at,
                                    };
                                }
                            };

                            wrapper.addEventListener('click', applyImageAsMain);

                            regenerateResultsGrid.appendChild(wrapper);

                            // --- Add each variation to the Recent Regenerations section ---
                            try {
                                if (typeof regenerationsGrid !== 'undefined' && regenerationsGrid) {
                                    // Show the regenerations section
                                    if (typeof regenerationsSection !== 'undefined' && regenerationsSection) {
                                        regenerationsSection.classList.remove('hidden');
                                    }

                                    const regenItem = document.createElement('div');
                                    regenItem.className = 'group relative aspect-square overflow-hidden rounded-md border-2 border-violet-500/50 bg-[#020617] hover:border-violet-400 hover:ring-2 hover:ring-violet-400/30 transition-all cursor-pointer';
                                    regenItem.style.animation = 'regen-glow 2s ease-in-out infinite';

                                    // Add "NEW" badge
                                    const badge = document.createElement('div');
                                    badge.className = 'absolute top-1.5 right-1.5 z-10 px-2 py-0.5 bg-violet-500 text-white text-[9px] font-bold rounded-full shadow-lg flex items-center gap-1';
                                    badge.innerHTML = '<span class="material-symbols-outlined text-[10px]">auto_awesome</span> NEW';

                                    const regenImg = document.createElement('img');
                                    regenImg.src = imgData.image_url;
                                    regenImg.alt = imgData.image_data?.prompt || 'Regenerated variation';
                                    regenImg.className = 'w-full h-full object-cover group-hover:scale-110 transition-transform duration-300';

                                    regenItem.appendChild(badge);
                                    regenItem.appendChild(regenImg);

                                    // Clicking a regeneration thumbnail applies it as main
                                    regenItem.addEventListener('click', (e) => {
                                        e.preventDefault();
                                        applyImageAsMain();
                                    });

                                    // Prepend so newest variations appear first
                                    regenerationsGrid.prepend(regenItem);
                                }
                            } catch (e) {
                                console.warn('Could not add variation to regenerations section:', e);
                            }
                        });

                        if (regenerateResultsSection) {
                            regenerateResultsSection.classList.remove('hidden');
                            // Ensure the variations section is brought into view for the user
                            try {
                                const scrollContainer = regenerateResultsSection.closest('.overflow-y-auto');
                                if (scrollContainer) {
                                    const top = regenerateResultsSection.offsetTop;
                                    scrollContainer.scrollTo({
                                        top: top - 16,
                                        behavior: 'smooth',
                                    });
                                } else if (typeof regenerateResultsSection.scrollIntoView === 'function') {
                                    regenerateResultsSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                                }
                            } catch (e) {
                                console.warn('Could not scroll regenerate results section into view:', e);
                            }
                        }
                    }
                } catch (error) {
                    console.error(error);
                    alert('An error occurred while regenerating variations.');
                } finally {
                    regenerateSubmitBtn.disabled = false;
                    regenerateSubmitBtn.classList.remove('regenerate-loading');
                    regenerateSubmitBtn.querySelector('span:last-child').textContent = 'Generate Variations';
                }
            });
        }

        // =============================================
        // IMAGE MODAL (GALLERY STYLE)
        // =============================================
        const modal = document.getElementById('imageModal');
        const modalImage = document.getElementById('modalImage');
        const modalClose = document.getElementById('modalClose');
        const modalPrev = document.getElementById('modalPrev');
        const modalNext = document.getElementById('modalNext');
        const modalPrompt = document.getElementById('modalPrompt');
        const modalNegativePrompt = document.getElementById('modalNegativePrompt');
        const modalNegativePromptSection = document.getElementById('modalNegativePromptSection');
        const modalModel = document.getElementById('modalModel');
        const modalProvider = document.getElementById('modalProvider');
        const modalProviderSection = document.getElementById('modalProviderSection');
        const modalParamsGrid = document.getElementById('modalParamsGrid');
        const modalDownloadBtn = document.getElementById('modalDownloadBtn');
        const modalDownloadCount = document.getElementById('modalDownloadCount');
        const modalCopyPromptIcon = document.getElementById('modalCopyPromptIcon');
        const modalShareBtn = document.getElementById('modalShareBtn');
        const modalFavoriteBtn = document.getElementById('modalFavoriteBtn');
        const modalFavoriteCount = document.getElementById('modalFavoriteCount');
        const modalOpenFullBtn = document.getElementById('modalOpenFullBtn');
        const modalThumbnails = document.getElementById('modalThumbnails');
        const modalUseInGeneratorBtn = document.getElementById('modalUseInGeneratorBtn');
        const modalCanvasBtn = document.getElementById('modalCanvasBtn');

        // Recent regenerations section
        const regenerationsSection = document.getElementById('regenerationsSection');
        const regenerationsGrid = document.getElementById('regenerationsGrid');
        const regenerationsGridSection = document.getElementById('regenerationsGridSection');
        const toggleRegenerationsBtn = document.getElementById('toggleRegenerationsBtn');
        const clearRegenerationsBtn = document.getElementById('clearRegenerationsBtn');

        // Recent images gallery
        const toolImagesGrid = document.getElementById('toolImagesGrid');
        const loadMoreImagesBtn = document.getElementById('loadMoreImagesBtn');
        const showLessImagesBtn = document.getElementById('showLessImagesBtn');
        const toolImagesEmptyState = document.getElementById('toolImagesEmptyState');
        const toolImagesSection = document.getElementById('toolImagesSection');
        const toggleImagesBtn = document.getElementById('toggleImagesBtn');
        const galleryLoadingState = document.getElementById('galleryLoadingState');
        let galleryPage = 0;
        let galleryLastPage = false;
        let galleryInitialized = false;

        // Fullscreen viewer
        const fullscreenViewer = document.getElementById('fullscreenViewer');
        const fullscreenImage = document.getElementById('fullscreenImage');
        const fullscreenClose = document.getElementById('fullscreenClose');

        // Current image data
        let currentImageData = null;
        let imagesData = [];
        let currentIndex = 0;

        // Open modal function
        function openModal(imageData) {
            currentImageData = imageData;
            updateModalContent();
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        // Close modal function
        function closeModal() {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }

        // Update modal content
        function updateModalContent() {
            if (!currentImageData) return;

            // Set main image
            if (modalImage) modalImage.src = currentImageData.imageUrl;

            // Set prompt
            if (modalPrompt) modalPrompt.textContent = currentImageData.prompt || 'AI generated artwork';

            // Set negative prompt
            if (modalNegativePrompt && modalNegativePromptSection) {
                if (currentImageData.negativePrompt) {
                    modalNegativePrompt.textContent = currentImageData.negativePrompt;
                    modalNegativePromptSection.style.display = 'block';
                } else {
                    modalNegativePromptSection.style.display = 'none';
                }
            }

            // Set model
            if (modalModel) {
                modalModel.textContent = currentImageData.model || 'AI Model';
            }

            // Set provider
            if (modalProvider && modalProviderSection) {
                if (currentImageData.provider) {
                    modalProvider.textContent = currentImageData.provider;
                    modalProviderSection.style.display = 'block';
                } else {
                    modalProviderSection.style.display = 'none';
                }
            }

            // Set parameters
            if (modalParamsGrid) {
                const params = currentImageData.params || {};
                modalParamsGrid.innerHTML = '';

                // Build params list - first add standard params if available
                const paramsList = [];

                // Add aspect ratio
                if (currentImageData.aspect || currentImageData.resolution) {
                    paramsList.push({ label: 'Aspect Ratio', value: currentImageData.aspect || currentImageData.resolution });
                }

                // Add tool name if available
                if (currentImageData.tool_name) {
                    paramsList.push({ label: 'Tool', value: currentImageData.tool_name });
                }

                // Add legacy params if available
                if (params.seed || currentImageData.seed) {
                    paramsList.push({ label: 'Seed', value: params.seed || currentImageData.seed });
                }
                if (params.steps || currentImageData.steps) {
                    paramsList.push({ label: 'Steps', value: params.steps || currentImageData.steps });
                }
                if (params.cfg_scale) {
                    paramsList.push({ label: 'CFG Scale', value: params.cfg_scale });
                }
                if (params.sampler) {
                    paramsList.push({ label: 'Sampler', value: params.sampler });
                }

                // Add any other feature params from database
                Object.entries(params).forEach(([key, value]) => {
                    if (value && !['seed', 'steps', 'cfg_scale', 'sampler', 'aspect_ratio'].includes(key)) {
                        // Format the key as a readable label
                        const label = key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                        paramsList.push({ label: label, value: value });
                    }
                });

                if (paramsList.length > 0) {
                    paramsList.forEach(param => {
                        const paramItem = document.createElement('div');
                        paramItem.className = 'technical-item';
                        paramItem.innerHTML = `
                            <span class="technical-label">${param.label}</span>
                            <span class="technical-value">${param.value}</span>
                        `;
                        modalParamsGrid.appendChild(paramItem);
                    });
                } else {
                    modalParamsGrid.innerHTML = '<p class="text-white/60 text-sm">No additional parameters available</p>';
                }
            }

            // Set counts
            if (modalDownloadCount) {
                modalDownloadCount.textContent = `${currentImageData.downloads || 0}`;
            }
            if (modalFavoriteCount) {
                modalFavoriteCount.textContent = `${currentImageData.favorites || 0}`;
            }

            // Update navigation visibility
            if (modalPrev) modalPrev.style.display = currentIndex > 0 ? 'flex' : 'none';
            if (modalNext) modalNext.style.display = currentIndex < imagesData.length - 1 ? 'flex' : 'none';

            // Update thumbnails
            updateThumbnails();
        }

        // Load images for the current tool (paginated)
        async function loadToolImages(reset = false) {
            if (!toolImagesGrid || !workspaceModal.dataset.toolId) return;

            if (reset) {
                galleryPage = 0;
                galleryLastPage = false;
                toolImagesGrid.innerHTML = '';
                // Show loading state
                if (galleryLoadingState) {
                    galleryLoadingState.classList.remove('hidden');
                    toolImagesGrid.classList.add('hidden');
                    if (toolImagesEmptyState) toolImagesEmptyState.classList.add('hidden');
                }
            }

            if (galleryLastPage) return;

            const nextPage = galleryPage + 1;

            // Show loading on load more button
            if (loadMoreImagesBtn && !reset) {
                loadMoreImagesBtn.classList.add('opacity-60', 'pointer-events-none');
                const btnText = loadMoreImagesBtn.querySelector('span:last-child');
                if (btnText) {
                    btnText.dataset.originalText = btnText.textContent;
                    btnText.textContent = 'Loading...';
                }
            } else {
                loadMoreImagesBtn?.classList.add('opacity-60', 'pointer-events-none');
            }

            try {
                const url = new URL('{{ route('nano.visual.tools.images') }}', window.location.origin);
                url.searchParams.set('tool_id', workspaceModal.dataset.toolId);
                url.searchParams.set('page', nextPage);

                const response = await fetch(url.toString(), {
                    headers: {
                        'Accept': 'application/json',
                    },
                });

                const json = await response.json();

                if (!response.ok || !json.success) {
                    console.warn('Failed to load images for tool', json);
                    // Hide loading state on error
                    if (galleryLoadingState) galleryLoadingState.classList.add('hidden');
                    if (toolImagesGrid) toolImagesGrid.classList.remove('hidden');
                    return;
                }

                const items = json.data || [];

                // Hide loading state
                if (galleryLoadingState) galleryLoadingState.classList.add('hidden');
                if (toolImagesGrid) toolImagesGrid.classList.remove('hidden');

                if (items.length === 0 && nextPage === 1) {
                    if (toolImagesEmptyState) toolImagesEmptyState.classList.remove('hidden');
                    // Hide both buttons if nothing to show
                    if (loadMoreImagesBtn) loadMoreImagesBtn.style.display = 'none';
                    if (showLessImagesBtn) showLessImagesBtn.style.display = 'none';
                    return;
                }

                if (toolImagesEmptyState) toolImagesEmptyState.classList.add('hidden');

                items.forEach((item) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'group relative aspect-square overflow-hidden rounded-md border border-[#0f172a] bg-[#020617] hover:border-primary/60 hover:ring-1 hover:ring-primary/30 transition-all cursor-pointer';

                    const img = document.createElement('img');
                    img.src = item.imageUrl;
                    img.alt = item.prompt || 'Generated image';
                    img.className = 'w-full h-full object-cover group-hover:scale-110 transition-transform duration-300';

                    wrapper.addEventListener('click', (e) => {
                        e.preventDefault();
                        const imageData = {
                            imageUrl: item.imageUrl,
                            prompt: item.prompt,
                            model: item.model,
                            resolution: item.resolution,
                            downloads: item.downloads,
                            favorites: item.favorites,
                            params: item.generation_data?.features || {},
                            aspect: item.generation_data?.aspect_ratio || item.resolution,
                            tool_name: item.generation_data?.tool_name || '',
                            created_at: item.created_at,
                        };

                        imagesData = [imageData];
                        currentIndex = 0;
                        openModal(imageData);
                    });

                    wrapper.appendChild(img);
                    toolImagesGrid.appendChild(wrapper);
                });

                galleryPage = json.current_page || nextPage;
                galleryLastPage = json.current_page >= json.last_page;

                // Update "Show more" button visibility
                if (loadMoreImagesBtn) {
                    loadMoreImagesBtn.classList.remove('opacity-60', 'pointer-events-none');
                    loadMoreImagesBtn.style.display = galleryLastPage ? 'none' : 'inline-flex';
                    // Restore button text
                    const btnText = loadMoreImagesBtn.querySelector('span:last-child');
                    if (btnText && btnText.dataset.originalText) {
                        btnText.textContent = btnText.dataset.originalText;
                    }
                }

                // Update "Show less" button visibility - show only if on page 2 or higher
                if (showLessImagesBtn) {
                    showLessImagesBtn.style.display = galleryPage > 1 ? 'inline-flex' : 'none';
                }
            } catch (error) {
                console.error('Error loading tool images', error);
                // Hide loading state on error
                if (galleryLoadingState) galleryLoadingState.classList.add('hidden');
                if (toolImagesGrid) toolImagesGrid.classList.remove('hidden');
            } finally {
                // Restore load more button
                if (loadMoreImagesBtn) {
                    loadMoreImagesBtn.classList.remove('opacity-60', 'pointer-events-none');
                    const btnText = loadMoreImagesBtn.querySelector('span:last-child');
                    if (btnText && btnText.dataset.originalText) {
                        btnText.textContent = btnText.dataset.originalText;
                        delete btnText.dataset.originalText;
                    }
                }
                // Ensure loading state is hidden
                if (galleryLoadingState) galleryLoadingState.classList.add('hidden');
                if (toolImagesGrid) toolImagesGrid.classList.remove('hidden');
            }
        }

        // Update thumbnails
        function updateThumbnails() {
            if (!modalThumbnails || imagesData.length === 0) {
                if (modalThumbnails) modalThumbnails.innerHTML = '';
                return;
            }

            modalThumbnails.innerHTML = '';

            // Show up to 5 thumbnails around current index
            const startIdx = Math.max(0, currentIndex - 2);
            const endIdx = Math.min(imagesData.length - 1, currentIndex + 2);

            for (let i = startIdx; i <= endIdx; i++) {
                const thumb = document.createElement('div');
                thumb.className = 'modal-thumbnail' + (i === currentIndex ? ' active' : '');
                thumb.style.backgroundImage = `url(${imagesData[i].imageUrl})`;
                thumb.addEventListener('click', () => {
                    currentIndex = i;
                    currentImageData = imagesData[i];
                    updateModalContent();
                });
                modalThumbnails.appendChild(thumb);
            }
        }

        // Handle clicking on test image
        testImage.addEventListener('click', () => {
            const imageData = {
                imageUrl: testImage.src,
                prompt: testImage.dataset.prompt || 'AI Generated Image',
                model: testImage.dataset.model || 'Stable Diffusion XL',
                provider: testImage.dataset.provider || 'Gemini',
                seed: testImage.dataset.seed || '12345678',
                steps: testImage.dataset.steps || '50',
                aspect: testImage.dataset.aspect || '1:1',
                downloads: 0,
                favorites: 0,
                params: {}
            };
            imagesData = [imageData];
            currentIndex = 0;
            openModal(imageData);
        });

        // Reset gallery when tool changes; start hidden and tool-specific
        function onToolChanged() {
            galleryPage = 0;
            galleryLastPage = false;
            galleryInitialized = false;
            if (toolImagesGrid) toolImagesGrid.innerHTML = '';
            if (toolImagesEmptyState) toolImagesEmptyState.classList.add('hidden');

            // Always hide gallery when switching tools so it doesn't carry over
            if (toolImagesSection && !toolImagesSection.classList.contains('hidden')) {
                toolImagesSection.classList.add('hidden');
            }

            // Reset toggle button label to "Show gallery"
            if (toggleImagesBtn && toggleImagesBtn.querySelector('span:last-child')) {
                toggleImagesBtn.querySelector('span:last-child').textContent = 'Show gallery';
            }

            // Hide "Show less" button when switching tools
            if (showLessImagesBtn) {
                showLessImagesBtn.style.display = 'none';
            }

            // Clear and hide regenerations section when switching tools
            if (regenerationsGrid) regenerationsGrid.innerHTML = '';
            if (regenerationsSection) regenerationsSection.classList.add('hidden');

            // Reset examples when switching tools so they don't carry over
            if (typeof currentExamples !== 'undefined') {
                currentExamples = [];
            }
            if (typeof examplesListContainer !== 'undefined' && examplesListContainer) {
                // Show loading state instead of "No examples available" to prevent flash
                examplesListContainer.innerHTML = `
                    <div class="flex flex-col items-center justify-center py-6">
                        <div class="animate-spin rounded-full h-6 w-6 border-2 border-cyan-400 border-t-transparent mb-2"></div>
                        <div class="text-slate-400 text-xs">Loading examples...</div>
                    </div>
                `;
            }
            // Hide examples dropdown when switching tools
            if (typeof examplesDropdown !== 'undefined' && examplesDropdown && !examplesDropdown.classList.contains('hidden')) {
                examplesDropdown.classList.add('hidden');
            }
        }

        // Toggle regenerations visibility
        if (toggleRegenerationsBtn && regenerationsGridSection) {
            toggleRegenerationsBtn.addEventListener('click', () => {
                const isHidden = regenerationsGridSection.classList.contains('hidden');

                if (isHidden) {
                    regenerationsGridSection.classList.remove('hidden');
                    if (toggleRegenerationsBtn.querySelector('span:last-child')) {
                        toggleRegenerationsBtn.querySelector('span:last-child').textContent = 'Hide';
                    }
                } else {
                    regenerationsGridSection.classList.add('hidden');
                    if (toggleRegenerationsBtn.querySelector('span:last-child')) {
                        toggleRegenerationsBtn.querySelector('span:last-child').textContent = 'Show';
                    }
                }
            });
        }

        // Clear regenerations
        if (clearRegenerationsBtn && regenerationsGrid) {
            clearRegenerationsBtn.addEventListener('click', () => {
                regenerationsGrid.innerHTML = '';
                if (regenerationsSection) {
                    regenerationsSection.classList.add('hidden');
                }
            });
        }

        // Toggle gallery visibility
        if (toggleImagesBtn && toolImagesSection) {
            toggleImagesBtn.addEventListener('click', () => {
                const isHidden = toolImagesSection.classList.contains('hidden');

                if (isHidden) {
                    toolImagesSection.classList.remove('hidden');
                    if (toggleImagesBtn.querySelector('span:last-child')) {
                        toggleImagesBtn.querySelector('span:last-child').textContent = 'Hide gallery';
                    }
                    if (!galleryInitialized && workspaceModal.dataset.toolId) {
                        loadToolImages(true);
                        galleryInitialized = true;
                    }
                } else {
                    toolImagesSection.classList.add('hidden');
                    if (toggleImagesBtn.querySelector('span:last-child')) {
                        toggleImagesBtn.querySelector('span:last-child').textContent = 'Show gallery';
                    }
                }
            });
        }

        // Load more button
        if (loadMoreImagesBtn) {
            loadMoreImagesBtn.addEventListener('click', () => {
                loadToolImages(false);
            });
        }

        // Show less button
        if (showLessImagesBtn) {
            showLessImagesBtn.addEventListener('click', () => {
                loadToolImages(true);
            });
        }

        // Handle clicking on generated image
        generatedImage.addEventListener('click', () => {
            // Use stored database data if available, otherwise fallback to basic info
            const imageData = lastGeneratedImageData || {
                imageUrl: generatedImage.src,
                prompt: prefixText.value || 'AI Generated Image',
                model: 'Gemini Imagen',
                provider: 'Google Gemini',
                aspect: '1:1',
                downloads: 0,
                favorites: 0,
                params: {}
            };
            imagesData = [imageData];
            currentIndex = 0;
            openModal(imageData);
        });

        // Handle clicking on tool preview images
        document.querySelectorAll('[data-image-view]').forEach(img => {
            if (img.id !== 'generatedImage' && img.id !== 'testImage') {
                img.addEventListener('click', () => {
                    const imageData = {
                        imageUrl: img.src,
                        prompt: img.alt || 'AI Generated Image',
                        model: 'Stable Diffusion XL',
                        provider: 'AI Provider',
                        seed: Math.floor(Math.random() * 999999999).toString(),
                        steps: '50',
                        aspect: '4:5',
                        downloads: 0,
                        favorites: 0,
                        params: {}
                    };
                    imagesData = [imageData];
                    currentIndex = 0;
                    openModal(imageData);
                });
            }
        });

        // Close modal events
        if (modalClose) modalClose.addEventListener('click', closeModal);

        // Navigation
        if (modalPrev) {
            modalPrev.addEventListener('click', () => {
                if (currentIndex > 0) {
                    currentIndex--;
                    currentImageData = imagesData[currentIndex];
                    updateModalContent();
                }
            });
        }
        if (modalNext) {
            modalNext.addEventListener('click', () => {
                if (currentIndex < imagesData.length - 1) {
                    currentIndex++;
                    currentImageData = imagesData[currentIndex];
                    updateModalContent();
                }
            });
        }

        // Close modal when clicking outside
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeModal();
            }
        });

        // Keyboard navigation
        document.addEventListener('keydown', (e) => {
            if (!modal.classList.contains('active')) return;
            if (e.key === 'Escape') {
                closeModal();
            } else if (e.key === 'ArrowLeft' && currentIndex > 0) {
                currentIndex--;
                currentImageData = imagesData[currentIndex];
                updateModalContent();
            } else if (e.key === 'ArrowRight' && currentIndex < imagesData.length - 1) {
                currentIndex++;
                currentImageData = imagesData[currentIndex];
                updateModalContent();
            }
        });

        // Download button
        if (modalDownloadBtn && modalImage) {
            modalDownloadBtn.addEventListener('click', async function() {
                if (!currentImageData) return;
                const imageUrl = modalImage.src;

                try {
                    const response = await fetch(imageUrl);
                    const blob = await response.blob();
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'generated-image.png';
                    document.body.appendChild(a);
                    a.click();
                    window.URL.revokeObjectURL(url);
                    document.body.removeChild(a);

                    // Update download count
                    currentImageData.downloads = (currentImageData.downloads || 0) + 1;
                    if (modalDownloadCount) {
                        modalDownloadCount.textContent = `${currentImageData.downloads}`;
                    }
                } catch (error) {
                    console.error('Download error:', error);
                    // Fallback direct download
                    const link = document.createElement('a');
                    link.href = imageUrl;
                    link.download = 'generated-image.png';
                    link.click();
                }
            });
        }

        // Copy prompt
        if (modalCopyPromptIcon && modalPrompt) {
            modalCopyPromptIcon.addEventListener('click', function(e) {
                e.stopPropagation();
                const promptText = modalPrompt.textContent;
                navigator.clipboard.writeText(promptText).then(() => {
                    const icon = modalCopyPromptIcon.querySelector('.material-symbols-outlined');
                    const originalText = icon.textContent;
                    icon.textContent = 'check';
                    setTimeout(() => {
                        icon.textContent = originalText;
                    }, 1500);
                });
            });
        }

        // Share button
        if (modalShareBtn && modalImage) {
            modalShareBtn.addEventListener('click', async function() {
                if (!currentImageData) return;

                if (navigator.share) {
                    try {
                        const response = await fetch(modalImage.src);
                        const blob = await response.blob();
                        const file = new File([blob], 'ai-image.png', { type: blob.type });
                        await navigator.share({
                            title: 'AI Generated Image',
                            files: [file]
                        });
                    } catch (error) {
                        console.error('Share error:', error);
                        // Fallback to clipboard
                        copyImageToClipboard(modalImage.src);
                    }
                } else {
                    copyImageToClipboard(modalImage.src);
                }
            });
        }

        // Copy image to clipboard
        async function copyImageToClipboard(imageUrl) {
            try {
                const response = await fetch(imageUrl);
                const blob = await response.blob();
                await navigator.clipboard.write([
                    new ClipboardItem({ [blob.type]: blob })
                ]);
                alert('Image copied to clipboard!');
            } catch (error) {
                console.error('Error copying to clipboard:', error);
                alert('Unable to copy image. Please download it instead.');
            }
        }

        // Favorite button
        if (modalFavoriteBtn) {
            modalFavoriteBtn.addEventListener('click', function() {
                if (!currentImageData) return;

                const isFavorited = modalFavoriteBtn.classList.contains('favorited');
                if (isFavorited) {
                    modalFavoriteBtn.classList.remove('favorited');
                    currentImageData.favorites = Math.max(0, (currentImageData.favorites || 0) - 1);
                } else {
                    modalFavoriteBtn.classList.add('favorited');
                    currentImageData.favorites = (currentImageData.favorites || 0) + 1;
                }

                if (modalFavoriteCount) {
                    modalFavoriteCount.textContent = `${currentImageData.favorites}`;
                }
            });
        }

        // Open full/fullscreen
        if (modalOpenFullBtn && modalImage) {
            modalOpenFullBtn.addEventListener('click', function() {
                const imageUrl = currentImageData?.imageUrl || modalImage.src;
                fullscreenImage.src = imageUrl;
                fullscreenViewer.classList.add('active');
            });
        }

        // Also allow clicking on modal image to go fullscreen
        if (modalImage) {
            modalImage.addEventListener('click', function() {
                const imageUrl = currentImageData?.imageUrl || modalImage.src;
                fullscreenImage.src = imageUrl;
                fullscreenViewer.classList.add('active');
            });
        }

        // Close fullscreen
        if (fullscreenClose) {
            fullscreenClose.addEventListener('click', function() {
                fullscreenViewer.classList.remove('active');
            });
        }
        if (fullscreenImage) {
            fullscreenImage.addEventListener('click', function() {
                fullscreenViewer.classList.remove('active');
            });
        }

        // Use in generator button
        if (modalUseInGeneratorBtn) {
            modalUseInGeneratorBtn.addEventListener('click', function() {
                if (!currentImageData) return;
                // Copy prompt to the input
                if (prefixText && currentImageData.prompt) {
                    prefixText.value = currentImageData.prompt;
                    autoResizeTextarea(prefixText);
                }
                closeModal();
            });
        }

        // Canvas button
        if (modalCanvasBtn) {
            modalCanvasBtn.addEventListener('click', function() {
                if (!currentImageData) return;
                // Navigate to canvas with image URL
                const canvasUrl = '' + '?image=' + encodeURIComponent(currentImageData.imageUrl);
                window.location.href = canvasUrl;
            });
        }

        // ========================================
        // EXAMPLES FUNCTIONALITY
        // ========================================

        const examplesBtn = document.getElementById('examplesBtn');
        const examplesDropdown = document.getElementById('examplesDropdown');
        const examplesListContainer = document.getElementById('examplesListContainer');
        const saveAsExampleBtn = document.getElementById('saveAsExampleBtn');
        const saveExampleModal = document.getElementById('saveExampleModal');
        const saveExampleBackdrop = document.getElementById('saveExampleBackdrop');
        const closeSaveExampleModal = document.getElementById('closeSaveExampleModal');
        const cancelSaveExample = document.getElementById('cancelSaveExample');
        const confirmSaveExample = document.getElementById('confirmSaveExample');
        const exampleTitle = document.getElementById('exampleTitle');

        let currentExamples = [];
        let currentGenerationData = null; // Store current generation data for saving as example

        // Toggle examples dropdown
        if (examplesBtn) {
            examplesBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                const isHidden = examplesDropdown.classList.contains('hidden');
                examplesDropdown.classList.toggle('hidden');
                
                // If opening dropdown and examples haven't been loaded yet, load them
                if (isHidden && workspaceModal.dataset.toolId) {
                    const toolId = workspaceModal.dataset.toolId;
                    // Check if examples are already loaded (currentExamples has items or container shows content)
                    const hasExamples = currentExamples && currentExamples.length > 0;
                    const containerHasContent = examplesListContainer && 
                        !examplesListContainer.innerHTML.includes('No examples available') &&
                        !examplesListContainer.innerHTML.includes('Loading examples');
                    
                    if (!hasExamples && !containerHasContent && typeof loadExamplesForTool === 'function') {
                        loadExamplesForTool(toolId);
                    }
                }
            });

            // Close dropdown when clicking outside
            document.addEventListener('click', (e) => {
                if (!examplesDropdown.contains(e.target) && !examplesBtn.contains(e.target)) {
                    examplesDropdown.classList.add('hidden');
                }
            });
        }

        // Load examples for current tool
        async function loadExamplesForTool(toolId) {
            if (!toolId) return;

            // Show loading state
            if (examplesListContainer) {
                examplesListContainer.innerHTML = `
                    <div class="flex flex-col items-center justify-center py-6">
                        <div class="animate-spin rounded-full h-6 w-6 border-2 border-cyan-400 border-t-transparent mb-2"></div>
                        <div class="text-slate-400 text-xs">Loading examples...</div>
                    </div>
                `;
            }

            try {
                const response = await fetch(`/nano-visual-tools/${toolId}/examples`);
                const data = await response.json();

                if (data.success && data.examples) {
                    currentExamples = data.examples;
                    displayExamples(data.examples);
                } else {
                    // Show error or empty state
                    if (examplesListContainer) {
                        examplesListContainer.innerHTML = '<div class="text-center text-slate-500 text-xs py-4">No examples available</div>';
                    }
                }
            } catch (error) {
                console.error('Error loading examples:', error);
                // Show error state
                if (examplesListContainer) {
                    examplesListContainer.innerHTML = '<div class="text-center text-red-400 text-xs py-4">Failed to load examples</div>';
                }
            }
        }

        // Display examples in dropdown
        function displayExamples(examples) {
            if (!examples || examples.length === 0) {
                examplesListContainer.innerHTML = '<div class="text-center text-slate-500 text-xs py-4">No examples available</div>';
                return;
            }

            examplesListContainer.innerHTML = examples.map(example => `
                <button
                    class="w-full flex items-start gap-3 p-2 rounded-lg hover:bg-[#1e293b] transition-all text-left example-item"
                    data-example-id="${example.id}"
                >
                    <img src="${example.result_image_url}" alt="${example.title}" class="w-16 h-16 rounded-lg object-cover border border-[#334155]">
                    <div class="flex-1 min-w-0">
                        <p class="text-white text-xs font-medium truncate">${example.title}</p>
                        <p class="text-slate-400 text-[10px] mt-0.5 line-clamp-2">${example.prompt || 'No prompt'}</p>
                    </div>
                </button>
            `).join('');

            // Add click handlers to example items
            document.querySelectorAll('.example-item').forEach(item => {
                item.addEventListener('click', () => {
                    const exampleId = item.dataset.exampleId;
                    loadExample(exampleId);
                    examplesDropdown.classList.add('hidden');
                });
            });
        }

        // Load similar tools for current tool
        function loadSimilarTools(currentToolSlug) {
            const similarToolsList = document.getElementById('similarToolsList');
            if (!similarToolsList || !currentToolSlug) return;

            // Show loading state
            similarToolsList.innerHTML = `
                <div class="col-span-3 flex flex-col items-center justify-center py-6">
                    <div class="animate-spin rounded-full h-6 w-6 border-2 border-cyan-400 border-t-transparent mb-2"></div>
                    <div class="text-slate-400 text-xs">Loading similar tools...</div>
                </div>
            `;

            const currentTool = toolsData[currentToolSlug];
            if (!currentTool) return;

            // Get tools in the same category, excluding the current tool
            const similarTools = Object.values(toolsData).filter(tool => {
                return tool.category === currentTool.category && tool.slug !== currentToolSlug;
            }).slice(0, 6); // Limit to 6 similar tools (2 rows of 3)

            if (similarTools.length === 0) {
                // If no tools in the same category, show random tools
                const randomTools = Object.values(toolsData).filter(tool => {
                    return tool.slug !== currentToolSlug;
                }).slice(0, 6);

                if (randomTools.length === 0) {
                    similarToolsList.innerHTML = '<div class="col-span-3 text-center text-slate-500 text-xs py-4">No similar tools available</div>';
                    return;
                }

                displaySimilarTools(randomTools);
            } else {
                displaySimilarTools(similarTools);
            }
        }

        // Display similar tools
        function displaySimilarTools(tools) {
            const similarToolsList = document.getElementById('similarToolsList');
            if (!similarToolsList) return;

            similarToolsList.innerHTML = tools.map(tool => {
                const previewImage = tool.preview_image
                    ? `/storage/${tool.preview_image}`
                    : 'https://via.placeholder.com/120x120?text=Tool';

                return `
                    <button
                        class="group w-full flex flex-col items-center p-2 rounded-lg hover:bg-[#1e293b] transition-all text-center border border-transparent hover:border-cyan-400/20 similar-tool-item"
                        data-tool-slug="${tool.slug}"
                        title="${tool.description || tool.name}"
                    >
                        <div class="relative w-full aspect-square mb-2">
                            <img src="${previewImage}" alt="${tool.name}" class="w-full h-full rounded-lg object-cover border border-[#334155]">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent opacity-0 group-hover:opacity-100 transition-opacity rounded-lg"></div>
                        </div>
                        <p class="text-white text-[10px] font-medium line-clamp-2 leading-tight">${tool.name}</p>
                    </button>
                `;
            }).join('');

            // Add click handlers to similar tool items
            document.querySelectorAll('.similar-tool-item').forEach(item => {
                item.addEventListener('click', () => {
                    const toolSlug = item.dataset.toolSlug;
                    // Find and click the corresponding tool card
                    const toolCard = document.querySelector(`.tool-card[data-tool="${toolSlug}"]`);
                    if (toolCard) {
                        toolCard.click();
                    }
                });
            });
        }

        // Load an example into the form
        async function loadExample(exampleId) {
            try {
                const response = await fetch(`/nano-visual-tools/example/${exampleId}`);
                const data = await response.json();

                if (data.success && data.example) {
                    const example = data.example;

                    // Get current tool to access image_uploads configuration
                    const toolId = workspaceModal.dataset.toolId;
                    const toolSlug = workspaceModal.dataset.toolSlug;
                    const tool = toolsData[toolSlug];
                    
                    // Verify the example belongs to the current tool
                    if (!tool || example.visual_tool_id != toolId) {
                        showNotification('This example does not belong to the current tool', 'error');
                        return;
                    }

                    // Load prompt
                    if (example.prompt) {
                        prefixText.value = example.prompt;
                        autoResizeTextarea(prefixText);
                    }

                    // Load features
                    if (example.features) {
                        Object.entries(example.features).forEach(([featureName, featureValue]) => {
                            // Use data-feature-name attribute selector which is more reliable
                            const input = document.querySelector(`[data-feature-name="${featureName}"]`);
                            if (input) {
                                input.value = featureValue;
                                // Trigger change event to update any dependent UI
                                input.dispatchEvent(new Event('change'));
                            }
                        });
                    }

                    // Load image uploads (reference images)
                    if (example.image_uploads && tool && tool.image_uploads) {
                        // example.image_uploads is an object with keys matching upload names and values being URLs
                        Object.entries(example.image_uploads).forEach(([uploadName, imageUrl]) => {
                            // Find the preview element for this upload
                            const uploadContainer = document.querySelector(`[data-upload-container="${uploadName}"]`);
                            if (uploadContainer) {
                                const preview = uploadContainer.querySelector('.image-preview-thumbnail');
                                const previewImg = preview?.querySelector('img');
                                
                                if (preview && previewImg && imageUrl) {
                                    previewImg.src = imageUrl;
                                    preview.classList.remove('hidden');
                                }
                            }
                        });
                    }

                    // Display the result image if available
                    if (example.result_image_url) {
                        if (generatedImage) {
                            generatedImage.src = example.result_image_url;
                            generatedImage.classList.remove('hidden');
                        }
                        if (awaitingState) {
                            awaitingState.classList.add('hidden');
                        }
                        if (generationLoader) {
                            generationLoader.classList.remove('active');
                        }
                        // Show action buttons
                        if (downloadBtn) downloadBtn.classList.remove('hidden');
                        if (shareBtn) shareBtn.classList.remove('hidden');
                        if (regenerateBtn) regenerateBtn.classList.remove('hidden');
                        if (deleteBtn) deleteBtn.classList.remove('hidden');
                    } else {
                        // No result image, show awaiting input state
                        if (generatedImage) {
                            generatedImage.classList.add('hidden');
                            generatedImage.src = '';
                        }
                        if (awaitingState) {
                            awaitingState.classList.remove('hidden');
                        }
                    }

                    // Show success message
                    showNotification('Example loaded successfully!', 'success');
                }
            } catch (error) {
                console.error('Error loading example:', error);
                showNotification('Failed to load example', 'error');
            }
        }

        // Show save as example modal
        if (saveAsExampleBtn) {
            saveAsExampleBtn.addEventListener('click', () => {
                if (!currentGenerationData) {
                    alert('No generation data available');
                    return;
                }
                exampleTitle.value = '';
                saveExampleModal.classList.remove('hidden');
            });
        }

        // Close save example modal
        function closeSaveExampleModalFunc() {
            saveExampleModal.classList.add('hidden');
        }

        if (closeSaveExampleModal) {
            closeSaveExampleModal.addEventListener('click', closeSaveExampleModalFunc);
        }
        if (cancelSaveExample) {
            cancelSaveExample.addEventListener('click', closeSaveExampleModalFunc);
        }
        if (saveExampleBackdrop) {
            saveExampleBackdrop.addEventListener('click', closeSaveExampleModalFunc);
        }

        // Confirm save example
        if (confirmSaveExample) {
            confirmSaveExample.addEventListener('click', async () => {
                const title = exampleTitle.value.trim();

                if (!title) {
                    alert('Please enter a title for this example');
                    return;
                }

                if (!currentGenerationData) {
                    alert('No generation data available');
                    return;
                }

                try {
                    confirmSaveExample.disabled = true;
                    confirmSaveExample.querySelector('span:last-child').textContent = 'Saving...';

                    const response = await fetch('{{ route('nano.visual.tools.save-example') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            visual_tool_id: currentGenerationData.tool_id,
                            title: title,
                            prompt: currentGenerationData.prompt,
                            features: currentGenerationData.features,
                            image_uploads: currentGenerationData.image_uploads,
                            result_image_url: currentGenerationData.result_image_url
                        })
                    });

                    const data = await response.json();

                    if (response.ok && data.success) {
                        showNotification('Example saved successfully!', 'success');
                        closeSaveExampleModalFunc();
                        // Reload examples for current tool
                        const toolId = workspaceModal.dataset.toolId;
                        if (toolId) {
                            loadExamplesForTool(toolId);
                        }
                    } else {
                        showNotification(data.error || 'Failed to save example', 'error');
                    }
                } catch (error) {
                    console.error('Error saving example:', error);
                    showNotification('Failed to save example', 'error');
                } finally {
                    confirmSaveExample.disabled = false;
                    confirmSaveExample.querySelector('span:last-child').textContent = 'Save Example';
                }
            });
        }

        // Helper function to show notifications
        function showNotification(message, type = 'success') {
            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 z-[300] px-4 py-3 rounded-lg shadow-lg ${
                type === 'success' ? 'bg-green-500' : 'bg-red-500'
            } text-white text-sm font-medium`;
            notification.textContent = message;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.remove();
            }, 3000);
        }

        // ========================================
        // END EXAMPLES FUNCTIONALITY
        // ========================================

        // ========================================
        // BACK TO TOP BUTTON
        // ========================================
        const backToTopBtn = document.getElementById('backToTopBtn');

        // Show/hide button based on scroll position
        window.addEventListener('scroll', () => {
            if (window.pageYOffset > 300) {
                backToTopBtn.classList.add('show');
            } else {
                backToTopBtn.classList.remove('show');
            }
        });

        // Scroll to top when button is clicked
        if (backToTopBtn) {
            backToTopBtn.addEventListener('click', () => {
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });
        }

        // Check hash on page load - called at the end to ensure all functions are defined
        setTimeout(() => {
            handleUrlHash();
        }, 100);
    });
</script>
</body>
</html>
