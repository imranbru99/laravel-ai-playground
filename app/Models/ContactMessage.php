<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $subject
 * @property string $message
 * @property ?string $ip_hash
 * @property string $status
 */
#[Fillable(['name', 'email', 'subject', 'message', 'ip_hash', 'status'])]
class ContactMessage extends Model {}
