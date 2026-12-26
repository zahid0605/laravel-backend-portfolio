<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = ['owner_id', 'idempotency_key', 'payload_hash', 'status', 'total_cents'];
    protected $hidden = ['payload_hash'];
    protected function casts(): array { return ['total_cents' => 'integer']; }
    public function items(): HasMany { return $this->hasMany(OrderItem::class); }
}
