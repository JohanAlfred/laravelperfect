<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'POS System')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --success: #27ae60;
            --danger: #e74c3c;
            --warning: #f39c12;
            --info: #16a085;
        }
        body { background: #f5f6fa; font-family: 'Segoe UI', sans-serif; }
        .sidebar { min-height: 100vh; background: var(--primary); }
        .sidebar .nav-link { color: rgba(255,255,255,0.7); padding: 12px 20px; border-radius: 8px; margin: 2px 8px; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255,255,255,0.1); color: white; }
        .sidebar .nav-link i { margin-right: 10px; }
        .card { border: none; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .card-header { background: white; border-bottom: 1px solid #eee; border-radius: 12px 12px 0 0; }
        .btn-primary { background: var(--primary); border: none; }
        .btn-primary:hover { background: #1a252f; }
        .stat-card { border-radius: 12px; padding: 20px; color: white; transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-value { font-size: 1.8rem; font-weight: bold; }
        .table thead { background: var(--primary); color: white; }
        .page-content { display: none; }
        .page-content.active { display: block; }
        .status-badge { padding: 5px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
        .status-paid { background: #d4edda; color: #155724; }
        .status-partial { background: #fff3cd; color: #856404; }
        .status-unpaid { background: #f8d7da; color: #721c24; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-cleared { background: #d4edda; color: #155724; }
        .status-bounced { background: #f8d7da; color: #721c24; }
        .status-cancelled { background: #e2e3e5; color: #383d41; }
        .form-label { font-weight: 500; color: #333; }
        .required::after { content: '*'; color: red; margin-left: 3px; }
        @media print { .no-print { display: none !important; } }
    </style>
    @yield('styles')
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 sidebar no-print">
                <div class="p-3 text-center border-bottom border-secondary">
                    <h5 class="text-white mb-0"><i class="bi bi-shop"></i> POS System</h5>
                </div>
                <nav class="nav flex-column mt-3">
                    <a class="nav-link {{ Request::is('dashboard*') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                    <a class="nav-link {{ Request::is('billing*') ? 'active' : '' }}" href="{{ route('billing.create') }}">
                        <i class="bi bi-cart-check"></i> Billing
                    </a>
                    <a class="nav-link {{ Request::is('grn*') ? 'active' : '' }}" href="{{ route('grn.create') }}">
                        <i class="bi bi-box-seam"></i> GRN (Purchase)
                    </a>
                    <a class="nav-link {{ Request::is('payments*') ? 'active' : '' }}" href="{{ route('payments.create') }}">
                        <i class="bi bi-cash-stack"></i> Customer Payments
                    </a>
                    <a class="nav-link {{ Request::is('supplier-payments*') ? 'active' : '' }}" href="{{ route('supplier-payments.create') }}">
                        <i class="bi bi-credit-card"></i> Supplier Payments
                    </a>
                    <a class="nav-link {{ Request::is('cheques*') ? 'active' : '' }}" href="{{ route('cheques.index') }}">
                        <i class="bi bi-check2-square"></i> Cheques
                    </a>
                    <a class="nav-link {{ Request::is('expenses*') ? 'active' : '' }}" href="{{ route('expenses.create') }}">
                        <i class="bi bi-receipt"></i> Expenses
                    </a>
                    <div class="text-white px-3 mt-3 mb-2 small text-uppercase">Master Data</div>
                    <a class="nav-link {{ Request::is('items*') ? 'active' : '' }}" href="{{ route('items.index') }}">
                        <i class="bi bi-box"></i> Items
                    </a>
                    <a class="nav-link {{ Request::is('customers*') ? 'active' : '' }}" href="{{ route('customers.index') }}">
                        <i class="bi bi-people"></i> Customers
                    </a>
                    <a class="nav-link {{ Request::is('suppliers*') ? 'active' : '' }}" href="{{ route('suppliers.index') }}">
                        <i class="bi bi-truck"></i> Suppliers
                    </a>
                    <a class="nav-link {{ Request::is('categories*') ? 'active' : '' }}" href="{{ route('categories.index') }}">
                        <i class="bi bi-tags"></i> Categories
                    </a>
                    <div class="text-white px-3 mt-3 mb-2 small text-uppercase">Reports</div>
                    <a class="nav-link {{ Request::is('reports*') ? 'active' : '' }}" href="{{ route('reports.index') }}">
                        <i class="bi bi-graph-up"></i> Reports
                    </a>
                    <a class="nav-link {{ Request::is('search*') ? 'active' : '' }}" href="{{ route('search') }}">
                        <i class="bi bi-search"></i> Invoice Search
                    </a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10" style="background: #f5f6fa; min-height: 100vh;">
                <!-- Top Bar -->
                <div class="bg-white p-3 d-flex justify-content-between align-items-center border-bottom no-print">
                    <h4 class="mb-0">@yield('pageTitle', 'Dashboard')</h4>
                    <div class="d-flex gap-3">
                        <button class="btn btn-primary" onclick="window.location.reload()">
                            <i class="bi bi-arrow-clockwise"></i> Refresh
                        </button>
                    </div>
                </div>
                
                <!-- Page Content -->
                <div class="p-4">
                    @yield('content')
                </div>
            </div>
        </div>
    </div>
    
    <!-- Toast Container -->
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;">
        @if(session('success'))
        <div class="toast align-items-center text-white bg-success border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body">{{ session('success') }}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
        @endif
        @if(session('error'))
        <div class="toast align-items-center text-white bg-danger border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body">{{ session('error') }}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
        @endif
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    @yield('scripts')
    <script>
        // Auto-show toasts
        document.querySelectorAll('.toast').forEach(toast => new bootstrap.Toast(toast).show());
        
        // Format number
        function formatNumber(num) {
            return parseFloat(num || 0).toFixed(2);
        }
        
        // Delete confirmation
        function confirmDelete(url) {
            if(confirm('Are you sure you want to delete this item?')) {
                window.location.href = url;
            }
        }
    </script>
</body>
</html>