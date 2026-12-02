<?php

// app/Models/ExpenseItem.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExpenseItem extends Model
{
    use HasFactory;

    protected $table = 'expense_items_new';

    protected $fillable = [
        'id',
        'description',
        'expense_type',
    ];

    public function expenses()
    {
        return $this->hasMany(ExpenseModel::class, 'expense_item_id');
    }

    // Scope to get items by expense type
    public function scopeByType($query, $type)
    {
        return $query->where('expense_type', $type);
    }
}