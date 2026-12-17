<?php

namespace Morched\Platform\Models;

use Illuminate\Database\Eloquent\Model;

class AiDocument extends Model
{
    protected $table = 'morched_ai_documents';

    protected $guarded = ['id'];
}
