<?php

namespace App\Services;

use App\Entity\Picture;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Serializer\SerializerInterface;

class StaffService
{
    private EntityManagerInterface $entityManager;
    private SerializerInterface $serializer;
    private UploadFileService $uploadFileService;

    public function __construct(
        EntityManagerInterface $entityManager, SerializerInterface $serializer, UploadFileService $uploadFileService
    ) {
        $this->entityManager = $entityManager;
        $this->serializer = $serializer;
        $this->uploadFileService = $uploadFileService;
    }

    public function staffDisplay($request, $staffs)
    {

       $elems = ['groups' => ['staffs', 'picture'], 'circular_reference_handler' => function ($object) {
                return $object->getId();
            }
        ];

        $urlFile = $request->getSchemeAndHttpHost() . '/images/';

        if (is_array($staffs)) {
            $dataStaffs = $this->serializer->normalize($staffs, 'json', $elems);

            foreach ($dataStaffs as &$data) {
                if (isset($data['pictures'])) {
                    foreach ($data['pictures'] as &$picture) {
                        $picture['url'] = $urlFile . basename($picture['url']);
                    }
                }
            }
            unset($picture);
            return $dataStaffs;
        }

        $dataStaff = $this->serializer->normalize($staffs, 'json', $elems);

        if (isset($dataStaff['pictures'])) {
            foreach ($dataStaff['pictures'] as &$picture) {
                if (isset($picture['url'])) {
                    $picture['url'] = $urlFile . basename($picture['url']);
                }
            }
        }

        return $dataStaff;
    }

    public function staffImage($staff, $image)
    {
        if (!$image) {
            return null;
        }

        if ($image->getSize() >= 2 * 1024 * 1024) {
            throw new \Exception('Fichier trop volumineux');
        }

        $url = $this->uploadFileService->upload($image);

        $picture = new Picture();
        $picture->setUrl($url);
        $picture->setStaff($staff);
        $staff->addPicture($picture);
        $this->entityManager->persist($staff);
        $this->entityManager->persist($picture);
    }
}
