<?php

class ReservationController extends BaseController
{
    public function index(): void
    {
        Auth::requireRole('manager', 'resepsionis');
        $this->renderWorkspace('reservations', 'Reservasi');
    }
}
