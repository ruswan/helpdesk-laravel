<?php

namespace App\Support\Activitylog;

use Closure;
use Illuminate\Support\HtmlString;
use Rmsramos\Activitylog\Infolists\Components\TimeLinePropertiesEntry as RmsramosTimeLinePropertiesEntry;

class TimeLinePropertiesEntry extends RmsramosTimeLinePropertiesEntry
{
    protected ?Closure $modifyProperties = null;

    public function modifyProperties(?Closure $modifyProperties): static
    {
        $this->modifyProperties = $modifyProperties;

        return $this;
    }

    protected function modifiedProperties($state): ?HtmlString
    {
        if ($this->modifyProperties !== null) {
            $state['properties'] = $this->evaluate($this->modifyProperties, ['properties' => $state['properties']]);
        }

        return parent::modifiedProperties($state);
    }
}
