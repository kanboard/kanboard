<?php

namespace Kanboard\Event;

class ProjectFileEvent extends GenericEvent
{
    public function getProjectId()
    {
        return $this->container['file']['project_id'] ?? null;
    }
}
