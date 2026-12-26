<?php

namespace App\Controller\Admin;

use App\Entity\AdminUser;
use App\Security\Voter\AdminUserVoter;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** @extends AbstractCrudController<AdminUser> */
final class AdminUserCrudController extends AbstractCrudController
{
    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher)
    {
    }

    public static function getEntityFqcn(): string
    {
        return AdminUser::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('administrateur')
            ->setEntityLabelInPlural('Administrateurs')
            ->setSearchFields(['email'])
            ->setEntityPermission(AdminUserVoter::MANAGE);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::BATCH_DELETE, Action::DETAIL)
            ->setPermissions([
                Action::INDEX => AdminUserVoter::MANAGE,
                Action::NEW => AdminUserVoter::MANAGE,
                Action::EDIT => AdminUserVoter::MANAGE,
                Action::DELETE => AdminUserVoter::DELETE,
            ]);
    }

    public function configureFields(string $pageName): iterable
    {
        yield EmailField::new('email', 'E-mail');
        yield TextField::new('plainPassword', Crud::PAGE_NEW === $pageName ? 'Mot de passe' : 'Nouveau mot de passe')
            ->onlyOnForms()
            ->setFormType(PasswordType::class)
            ->setRequired(Crud::PAGE_NEW === $pageName)
            ->setFormTypeOption('attr', ['autocomplete' => 'new-password'])
            ->setHelp(\sprintf('%d caractères minimum.%s', AdminUser::PASSWORD_MIN_LENGTH, Crud::PAGE_NEW === $pageName ? '' : ' Laissez vide pour garder le mot de passe actuel.'));

        $edited = Crud::PAGE_EDIT === $pageName ? $this->getContext()?->getEntity()->getInstance() : null;
        yield BooleanField::new('superAdmin', 'Super admin')
            ->renderAsSwitch(false)
            ->setFormTypeOption('disabled', null !== $edited && !$this->isGranted(AdminUserVoter::CHANGE_ROLE, $edited))
            ->setHelp('Peut aussi supprimer des contacts et gérer les administrateurs.');
    }

    public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $this->hashPassword($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $this->hashPassword($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    private function hashPassword(AdminUser $admin): void
    {
        if (null !== $password = $admin->getPlainPassword()) {
            $admin->setPassword($this->passwordHasher->hashPassword($admin, $password))->setPlainPassword(null);
        }
    }
}
