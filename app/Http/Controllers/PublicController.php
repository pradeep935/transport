<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

/** Pages open to everyone: registration types and business partner categories. */
class PublicController extends Controller
{
    private const CATEGORIES = [
        'oem-parts' => ['title' => 'OEM / Parts', 'text' => 'Sell truck parts, manage product stock, buyer requests and payments.', 'icon' => 'gearFill', 'image' => 'oem-parts.png'],
        'insurance' => ['title' => 'Insurance', 'text' => 'Offer insurance plans, manage policies and customer support.', 'icon' => 'shieldFill', 'image' => 'driver-truck.png'],
        'gps' => ['title' => 'GPS Companies', 'text' => 'Sell GPS devices, track vehicle location, billing and subscriptions.', 'icon' => 'pinFill', 'image' => 'driver-truck.png'],
        'vehicle-manufacturer' => ['title' => 'Vehicle Manufacturer', 'text' => 'Sell new commercial vehicles, manage leads, bookings and payments.', 'icon' => 'truckFill', 'image' => 'login-truck.png'],
    ];

    public function partners(): Response
    {
        return Inertia::render('Public/Partners', [
            'categories' => collect(self::CATEGORIES)->map(fn ($c, $slug) => $c + ['slug' => $slug])->values(),
        ]);
    }

    public function partner(string $slug): Response
    {
        abort_unless(isset(self::CATEGORIES[$slug]), 404);

        return Inertia::render('Public/Partner', ['category' => self::CATEGORIES[$slug]]);
    }
}
