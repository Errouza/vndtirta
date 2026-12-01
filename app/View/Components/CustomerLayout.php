<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class CustomerLayout extends Component
{
    /**
     * Render layout khusus untuk pelanggan.
     */
    public function render(): View
    {
        return view('layouts.customer');
    }
}
