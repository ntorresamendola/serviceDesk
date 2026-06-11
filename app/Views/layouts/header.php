<header class="navbar navbar-dark app-topbar sticky-top flex-md-nowrap p-0 shadow-sm">
    <a class="navbar-brand col-md-3 col-lg-2 me-0 px-3" href="<?= url('/dashboard'); ?>">
        ServiceDesk
    </a>
    <div class="navbar-nav px-3">
        <div class="nav-item text-nowrap">
            <form action="<?= url('/logout'); ?>" method="post">
                <?= csrf_field(); ?>
                <button class="btn btn-sm app-logout-button" type="submit">Sair</button>
            </form>
        </div>
    </div>
</header>
