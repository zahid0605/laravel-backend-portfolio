<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class StockMovement extends Model
{
    protected $fillable = ['order_id', 'delta', 'reason'];
    protected function casts(): array { return ['delta' => 'integer']; }
}
