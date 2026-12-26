<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class LeadActivity extends Model
{
    protected $fillable = ['from_stage', 'to_stage', 'reason'];
}
