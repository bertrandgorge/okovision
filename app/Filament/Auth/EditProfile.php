<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;

/** Profil sans mot de passe (connexion par lien magique), avec la préférence d'affichage. Jamais accessible en démo. */
class EditProfile extends BaseEditProfile
{
    #[Unexposed]
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getNameFormComponent(),
            $this->getEmailFormComponent(),
            Toggle::make('dark_mode')->label('Mode sombre')
                ->helperText('Enregistré avec votre compte, sur tous vos appareils. La démo reste en mode clair.'),
        ]);
    }
}
