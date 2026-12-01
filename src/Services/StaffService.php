<?php

namespace App\Services;

use Symfony\Component\Serializer\SerializerInterface;

class StaffService
{
    private SerializerInterface $serializer;

    public function __construct(SerializerInterface $serializer)
    {
        $this->serializer = $serializer;
    }

    public function staffDisplay($staffs)
    {
        return $this->serializer->normalize($staffs, 'json', ['groups' => ['staffs'],
            'circular_reference_handler' => function ($object) {
                return $object->getId();
            }
        ]);
    }
}
