<?php

class Camera {
    private $id;
    private $name;
    private $status;

    public function __construct($id, $name, $status = 'inactive') {
        $this->id = $id;
        $this->name = $name;
        $this->status = $status;
    }

    public function getId() {
        return $this->id;
    }

    public function getName() {
        return $this->name;
    }

    public function getStatus() {
        return $this->status;
    }

    public function activate() {
        $this->status = 'active';
    }

    public function deactivate() {
        $this->status = 'inactive';
    }

    public function isActive() {
        return $this->status === 'active';
    }
}