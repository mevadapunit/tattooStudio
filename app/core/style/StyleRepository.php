<?php
namespace App\core\style;

use App\Models\Style;

class StyleRepository implements StyleInterface {
    public function getAllStyle(){
        return Style::orderBy('id', 'asc')->get();
    }
    public function getStyleById($id)
    {
        $style = Style::find($id);
        if (!$style) return false;

        return Style::find($id);

    }
}
