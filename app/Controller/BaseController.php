<?php

abstract class BaseController
{
    protected function renderWorkspace(
        string $page,
        string $pageTitle,
        ?string $contentView = null,
        array $viewData = []
    ): void {
        $contentViewPath = $contentView === null
            ? null
            : BASE_PATH . '/app/Views/' . $contentView;

        require BASE_PATH . '/app/Views/layouts/workspace.php';
    }
}
