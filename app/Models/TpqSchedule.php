<?php

namespace App\Models;

use App\Models\Concerns\HasSortOrder;
use Database\Factories\TpqScheduleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TpqSchedule extends Model
{
    /** @use HasFactory<TpqScheduleFactory> */
    use HasFactory, HasSortOrder;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'days',
        'time',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function label(): string
    {
        return $this->days.' · '.$this->time;
    }
}
