<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class OrderItem extends Model
{
    public $timestamps = false;
    protected $fillable = ['product_id', 'quantity', 'unit_price_cents'];
    protected function casts(): array { return ['quantity' => 'integer', 'unit_price_cents' => 'integer']; }
}
