<?php

namespace Vereinshafen\Example;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Fields: text and the optional file.
 *
 * @extends AbstractType<array<string, mixed>>
 */
final class NoteType extends AbstractType
{
    public function __construct(private readonly TranslatorInterface $translator)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('text', TextType::class, [
            'label' => 'note.text',
            'required' => false,
            'attr' => ['data-example--counter-target' => 'field', 'data-action' => 'input->example--counter#update'],
            'constraints' => [new NotBlank(message: $this->translator->trans('note.blank', [], 'example')), new Length(max: 255, maxMessage: $this->translator->trans('note.long', [], 'example'))],
        ]);
        $tooLarge = $this->translator->trans('note.file_too_large', [], 'example');
        $builder->add('file', FileType::class, ['label' => 'note.file', 'required' => false, 'constraints' => [new File(
            maxSize: '1Mi',
            maxSizeMessage: $tooLarge,
            uploadIniSizeErrorMessage: $tooLarge,
            uploadFormSizeErrorMessage: $tooLarge,
            uploadErrorMessage: $this->translator->trans('note.file_failed', [], 'example'),
        )]]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'translation_domain' => 'example',
            'post_max_size_message' => $this->translator->trans('note.file_too_large', [], 'example'),
        ]);
    }

    public function getBlockPrefix(): string
    {
        return '';
    }
}
