<?php

class ReportController extends BaseController
{
    public function index(): void
    {
        Auth::requireRole('manager');
        $this->renderWorkspace('reports', 'Laporan');
    }
}
