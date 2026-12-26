<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    protected $fillable = ['owner_id', 'company', 'contact_name', 'contact_email', 'stage', 'estimated_value_cents', 'notes'];
    protected function casts(): array { return ['estimated_value_cents' => 'integer']; }
    public function activities(): HasMany { return $this->hasMany(LeadActivity::class); }
}
