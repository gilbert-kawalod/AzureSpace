<?php

abstract class BaseController
{
    protected function renderWorkspace(string $page, string $pageTitle): void
    {
        require BASE_PATH . '/app/Views/layouts/workspace.php';
    }
}
