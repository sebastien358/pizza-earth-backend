<?php

namespace App\Services;

use Symfony\Component\Serializer\SerializerInterface;

class ContactService
{
    private SerializerInterface $serializer;

    public function __construct(SerializerInterface $serializer)
    {
        $this->serializer = $serializer;
    }

    public function contactDisplay($contacts)
    {
        return $this->serializer->normalize($contacts, 'json', ['groups' => ['contacts'],
            'circular_reference_handler' => function ($object) {
                return $object->getId();
            }
        ]);
    }
}
