from django.contrib.auth import get_user_model
from django.core.management.base import BaseCommand


class Command(BaseCommand):
    help = 'Crée les comptes Django de démonstration AgroTrace.'

    def handle(self, *args, **options):
        user_model = get_user_model()

        accounts = (
            ('admin@ambodisaina.test', 'Admin Vergers Ambodisaina', True),
            ('responsable@ambodisaina.test', 'Responsable Vergers Ambodisaina', False),
            ('technicien@ambodisaina.test', 'Technicien Vergers Ambodisaina', False),
            ('admin@foulpointe.test', 'Admin Litchis de Foulpointe', True),
            ('responsable@foulpointe.test', 'Responsable Litchis de Foulpointe', False),
            ('technicien@foulpointe.test', 'Technicien Litchis de Foulpointe', False),
        )

        for username, name, is_staff in accounts:
            user, created = user_model.objects.get_or_create(username=username, defaults={
                'email': username,
                'first_name': name,
                'is_staff': is_staff,
                'is_superuser': is_staff,
            })
            user.email = username
            user.first_name = name
            user.is_staff = is_staff
            user.is_superuser = is_staff
            user.set_password('password')
            user.save()

            state = 'créé' if created else 'mis à jour'
            self.stdout.write(self.style.SUCCESS(f'{username} — {state}'))
