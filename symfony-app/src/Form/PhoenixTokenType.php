<?php

declare(strict_types=1);

namespace App\Form;

use App\Dto\PhoenixTokenDto;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** @extends AbstractType<PhoenixTokenDto> */
class PhoenixTokenType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('phoenixApiToken', TextType::class, [
            'required' => false,
            'label' => 'Phoenix API Token',
            'attr' => [
                'placeholder' => 'Enter your Phoenix API access token',
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PhoenixTokenDto::class,
        ]);
    }
}
