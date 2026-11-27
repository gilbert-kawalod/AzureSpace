<?php

class ScheduleController extends BaseController
{
    public function index(): void
    {
        Auth::requireRole('manager', 'resepsionis');
        $this->renderWorkspace('schedule', 'Jadwal Ruangan');
    }
}
