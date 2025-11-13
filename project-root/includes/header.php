<?php 
require_once 'config.php'; 
$page_title = $page_title ?? 'VideoMaster';
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - VideoMaster</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Pacifico&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#8b5cf6', // Fiolet
                        secondary: '#ec4899', // Róż
                        dark: '#111827',
                        darker: '#030712'
                    },
                    borderRadius: {
                        DEFAULT: '8px'
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .gradient-text {
            background: linear-gradient(90deg, #8b5cf6, #ec4899);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .sidebar { transition: transform 0.3s ease-in-out; }
        .sidebar.hidden { transform: translateX(-100%); }
        @media (min-width: 768px) {
            .sidebar.hidden { transform: translateX(0); }
        }
    </style>
</head>
<body class="bg-darker text-white min-h-screen">
    <!-- Kontener główny -->
    <div class="flex">
        <!-- Nawigacja (Sidebar/Header) zostanie dołączona osobno -->