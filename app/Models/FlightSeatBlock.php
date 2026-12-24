<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FlightSeatBlock extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'pnr',
        'airline',
        'flight_number',
        'from_sector',
        'to_sector',
        'flight_date',
        'dep_time',
        'arr_time',
        'return_pnr',
        'return_flight_number',
        'return_from_sector',
        'return_to_sector',
        'return_date',
        'return_dep_time',
        'return_arr_time',
        'total_seats',
        'cost_per_seat',
        'supplier',
        'status',
        'notes',
    ];

    protected $casts = [
        'flight_date'   => 'date',
        'return_date'   => 'date',
        'total_seats'   => 'integer',
        'cost_per_seat' => 'decimal:2',
    ];
}
