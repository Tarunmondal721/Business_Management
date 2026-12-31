<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use BelongsToCompany, BelongsToBranch, Auditable;

    protected $guarded = [];
    protected $casts = ["paid_on" => "date"];

    public function getPartyAttribute()
    {
        return $this->relationLoaded("partyRecord")
            ? $this->getRelation("partyRecord")
            : tap(\App\Support\PartyType::model($this->party_type)::find($this->party_id), fn ($p) => $this->setRelation("partyRecord", $p));
    }
}
