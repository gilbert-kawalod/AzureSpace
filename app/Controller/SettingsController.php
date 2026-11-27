<?php

class SettingsController extends BaseController
{
    public function index(): void
    {
        Auth::requireRole('manager');
        $this->renderWorkspace('settings', 'Pengaturan');
    }
}
