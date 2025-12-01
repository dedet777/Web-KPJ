<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>KPJ Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />

  <style>
    body {
      margin: 0;
      background-color: #f4f6fa;
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
      overflow-x: hidden;
    }

    /* Sidebar */
    .sidebar {
      position: fixed;
      top: 0;
      left: 0;
      height: 100vh;
      width: 250px;
      background: linear-gradient(180deg, #0d6efd, #0b5ed7);
      color: #fff;
      transition: all 0.4s ease;
      z-index: 1050;
      box-shadow: 2px 0 10px rgba(0, 0, 0, 0.15);
    }

    .sidebar.collapsed {
      left: -250px;
    }

    .sidebar .brand {
      padding: 1.3rem;
      text-align: center;
      font-size: 1.3rem;
      font-weight: bold;
      background: rgba(255, 255, 255, 0.1);
      border-bottom: 1px solid rgba(255, 255, 255, 0.15);
    }

    .sidebar .nav-link {
      color: #e2e6f3;
      padding: 0.9rem 1.5rem;
      display: block;
      text-decoration: none;
      transition: all 0.3s;
      border-left: 3px solid transparent;
    }

    .sidebar .nav-link:hover,
    .sidebar .nav-link.active {
      background-color: rgba(255, 255, 255, 0.15);
      border-left: 3px solid #fff;
      color: #fff;
    }

    /* Main Area */
    .main {
      margin-left: 250px;
      transition: all 0.4s ease;
      padding: 1.5rem;
    }

    .main.expanded {
      margin-left: 0;
    }

    /* Topbar */
    .topbar {
      background-color: #fff;
      padding: 0.8rem 1.2rem;
      border-radius: 12px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
      display: flex;
      justify-content: space-between;
      align-items: center;
      position: sticky;
      top: 0;
      z-index: 100;
    }

    .toggle-btn {
      background: none;
      border: none;
      font-size: 1.6rem;
      color: #0d6efd;
      cursor: pointer;
      transition: transform 0.3s ease;
    }

    .toggle-btn:hover {
      transform: scale(1.1);
    }

    .user-info {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .user-info img {
      width: 40px;
      height: 40px;
      border-radius: 50%;
    }

    .user-info span {
      font-weight: 600;
      color: #333;
    }

    /* Konten */
    .content {
      background: #fff;
      border-radius: 12px;
      padding: 2rem;
      margin-top: 1.5rem;
      box-shadow: 0 3px 15px rgba(0, 0, 0, 0.05);
      animation: fadeIn 0.6s ease;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: translateY(0); }
    }

    /* Footer */
    footer {
      text-align: center;
      padding: 1rem;
      color: #6c757d;
      font-size: 0.9rem;
    }

    footer a {
      color: #0d6efd;
      text-decoration: none;
    }

    footer a:hover {
      text-decoration: underline;
    }

    /* Responsif */
    @media (max-width: 992px) {
      .sidebar {
        left: -250px;
      }
      .sidebar.show {
        left: 0;
      }
      .main {
        margin-left: 0;
      }
    }
  </style>
</head>
<body>
  <!-- Sidebar -->
  <div class="sidebar" id="sidebar">
    <div class="brand">KPJ Dashboard</div>

    <a href="{{ route('kpj.index') }}" class="nav-link {{ request()->is('kpj*') ? 'active' : '' }}">📊 Cek KPJ</a>
    <a href="{{ route('lasik.index') }}" class="nav-link {{ request()->is('lasik*') ? 'active' : '' }}">👁️ Cek Lasik</a>
    <a href="{{ route('dpt.index') }}" class="nav-link {{ request()->is('dpt*') ? 'active' : '' }}">🧾 Cek DPT</a>
    <a href="{{ route('ternak.index') }}" class="nav-link {{ request()->is('ternak*') ? 'active' : '' }}">🐄 Kelola Ternak</a>
  </div>

  <!-- Main -->
  <div class="main" id="mainContent">
    <div class="topbar">
      <button class="toggle-btn" id="toggleSidebar">☰</button>
      <div class="user-info">
        <img src="https://ui-avatars.com/api/?name={{ urlencode(Auth::user()->name ?? 'User') }}&background=0d6efd&color=fff" alt="User" />
        <span>{{ Auth::user()->name ?? 'User' }}</span>
      </div>
    </div>

    <div class="content">
      @yield('content')
    </div>

    <footer>
      © 2025 <a href="#">Piwz</a> | Semua hak dilindungi.
    </footer>
  </div>

  <script>
    const toggleBtn = document.getElementById("toggleSidebar");
    const sidebar = document.getElementById("sidebar");
    const main = document.getElementById("mainContent");

    toggleBtn.addEventListener("click", () => {
      sidebar.classList.toggle("collapsed");
      main.classList.toggle("expanded");
    });
  </script>
</body>
</html>
