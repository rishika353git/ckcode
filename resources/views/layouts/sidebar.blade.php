<!-- Main Sidebar Container -->
<aside class="main-sidebar sidebar-dark-primary elevation-4">
  <!-- Brand Logo -->
  <a href="{{ route('home') }}" class="brand-link">
    <img src="{{ asset('dist/img/logo-1.png')}}" alt="Counsil Konnect Logo" class="brand-image img-circle elevation-3" style="opacity: .8">
    <span class="brand-text font-weight-light">Counsil Konnect</span>
  </a>

  <!-- Sidebar -->
  <div class="sidebar">
    <!-- Sidebar user panel -->
    <div class="user-panel mt-3 pb-3 mb-3 d-flex">
      <div class="image">
        <img src="{{ asset('dist/img/avatar.png')}}" class="img-circle elevation-2" alt="User Image">
      </div>
      <div class="info">
        <a href="#" class="d-block">Admin</a>
      </div>
    </div>

    <!-- SidebarSearch Form -->
    <div class="form-inline">
      <div class="input-group" data-widget="sidebar-search">
        <input class="form-control form-control-sidebar" type="search" placeholder="Search" aria-label="Search">
        <div class="input-group-append">
          <button class="btn btn-sidebar">
            <i class="fas fa-search fa-fw"></i>
          </button>
        </div>
      </div>
    </div>

    <!-- Sidebar Menu -->
    <nav class="mt-2">
      <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">

        <!-- Dashboard -->
        <li class="nav-item">
          <a href="{{ route('home') }}" class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}">
            <i class="nav-icon fas fa-chart-line"></i>
            <p>Dashboard</p>
          </a>
        </li>

        <!-- Users -->
        <li class="nav-item has-treeview {{ request()->routeIs('pendinguser','activeuser','rejectuser') ? 'menu-open' : '' }}">
          <a href="#" class="nav-link {{ request()->routeIs('pendinguser','activeuser','rejectuser') ? 'active' : '' }}">
            <i class="nav-icon fas fa-users"></i>
            <p>
              Users
              <i class="fas fa-angle-left right"></i>
            </p>
          </a>
          <ul class="nav nav-treeview">
            <li class="nav-item">
              <a href="{{ route('pendinguser') }}" class="nav-link {{ request()->routeIs('pendinguser') ? 'active' : '' }}">
                <i class="far fa-clock nav-icon"></i>
                <p>Pending Users</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="{{ route('activeuser') }}" class="nav-link {{ request()->routeIs('activeuser') ? 'active' : '' }}">
                <i class="far fa-check-circle nav-icon"></i>
                <p>Active Users</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="{{ route('rejectuser') }}" class="nav-link {{ request()->routeIs('rejectuser') ? 'active' : '' }}">
                <i class="far fa-times-circle nav-icon"></i>
                <p>Reject Users</p>
              </a>
            </li>
             <li class="nav-item">
  <a href="{{ route('blockeduser') }}" class="nav-link {{ request()->routeIs('blockeduser') ? 'active' : '' }}">
    <i class="fas fa-ban nav-icon"></i> <!-- Updated icon -->
    <p>Block Users</p>
  </a>
</li>

          </ul>
        </li>

        <!-- Courts -->
        <li class="nav-item has-treeview {{ request()->routeIs('courts','subcourts') ? 'menu-open' : '' }}">
          <a href="#" class="nav-link {{ request()->routeIs('courts','subcourts') ? 'active' : '' }}">
            <i class="nav-icon fas fa-gavel"></i>
            <p>
              Courts
              <i class="right fas fa-angle-left"></i>
            </p>
          </a>
          <ul class="nav nav-treeview">
            <li class="nav-item">
              <a href="{{ route('courts') }}" class="nav-link {{ request()->routeIs('courts') ? 'active' : '' }}">
                <i class="far fa-building nav-icon"></i>
                <p>Main Courts</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="{{ route('subcourts') }}" class="nav-link {{ request()->routeIs('subcourts') ? 'active' : '' }}">
                <i class="fas fa-landmark nav-icon"></i>
                <p>Sub Courts</p>
              </a>
            </li>
          </ul>
        </li>

        <!-- Forum Categories -->
        <li class="nav-item">
          <a href="{{ route('forums') }}" class="nav-link {{ request()->routeIs('forums') ? 'active' : '' }}">
            <i class="nav-icon fas fa-comments"></i>
            <p>Forum Categories</p>
          </a>
        </li>

        <!-- Premium Plans -->
        <li class="nav-item">
          <a href="{{ route('plans') }}" class="nav-link {{ request()->routeIs('plans') ? 'active' : '' }}">
            <i class="nav-icon fas fa-crown"></i>
            <p>Premium</p>
          </a>
        </li>

        <!-- Areas of Practice -->
        <li class="nav-item">
          <a href="{{ route('area.practice') }}" class="nav-link {{ request()->routeIs('area.practice') ? 'active' : '' }}">
            <i class="nav-icon fas fa-briefcase"></i>
            <p>Areas of Practice</p>
          </a>
        </li>

        <!-- Skills -->
        <li class="nav-item">
          <a href="{{ route('skills') }}" class="nav-link {{ request()->routeIs('skills') ? 'active' : '' }}">
            <i class="nav-icon fas fa-lightbulb"></i>
            <p>Skill</p>
          </a>
        </li>

        <!-- Topics & Groups -->
        <li class="nav-item has-treeview {{ request()->routeIs('TopicnGroups','Groups') ? 'menu-open' : '' }}">
          <a href="#" class="nav-link {{ request()->routeIs('TopicnGroups','Groups') ? 'active' : '' }}">
            <i class="nav-icon fas fa-layer-group"></i>
            <p>
              Topics and Groups
              <i class="right fas fa-angle-left"></i>
            </p>
          </a>
          <ul class="nav nav-treeview">
            <li class="nav-item">
              <a href="{{ route('TopicnGroups') }}" class="nav-link {{ request()->routeIs('TopicnGroups') ? 'active' : '' }}">
                <i class="far fa-comment-dots nav-icon"></i>
                <p>Topics</p>
              </a>
            </li>
            <li class="nav-item">
<a href="{{ route('Groups') }}" class="nav-link {{ request()->routeIs('Groups') ? 'active' : '' }}">
    <i class="fas fa-layer-group nav-icon"></i>
    <p>Groups</p>
</a>

            </li>
          </ul>
        </li>

        <!-- Withdrawal Request -->
        <li class="nav-item">
          <a href="{{ route('withdrawal.request') }}" class="nav-link {{ request()->routeIs('withdrawal.request') ? 'active' : '' }}">
            <i class="nav-icon fas fa-wallet"></i>
            <p>Withdrawal Request</p>
          </a>
        </li>

                <li class="nav-item">
          <a href="{{ route('logout') }}" class="nav-link">
           <i class="nav-icon fas fa-sign-out-alt"></i><p>Logout</p>
          </a>
        </li>

      </ul>
    </nav>
  </div>
</aside>
