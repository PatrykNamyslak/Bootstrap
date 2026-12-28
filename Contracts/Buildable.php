<?php
namespace PatrykNamyslak\Bootstrap;

interface Buildable {
    /**
     * Method that initiates the build process of an object.
     */
    public function build(): static;
}