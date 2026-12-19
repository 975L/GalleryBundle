<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Form\Block;

use c975L\UiBundle\Form\Block\AbstractBlockType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Positive;

class GalleryCategoriesBlockType extends AbstractBlockType
{
    protected const string TRANSLATION_DOMAIN = 'gallery';

    // The settings this block kind is given on the page it sits in
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('max', IntegerType::class, [
                'label' => 'label.block_max_categories',
                'required' => false,
                'attr' => ['min' => 1],
                'constraints' => [new Positive()],
            ])
        ;
    }
}
