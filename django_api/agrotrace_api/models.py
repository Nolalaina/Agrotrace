from django.db import models


class Exploitation(models.Model):
    nom = models.CharField(max_length=150)
    adresse = models.CharField(max_length=255, blank=True)
    created_at = models.DateTimeField(auto_now_add=True)

    def __str__(self) -> str:
        return self.nom


class Parcelle(models.Model):
    exploitation = models.ForeignKey(Exploitation, on_delete=models.CASCADE, related_name='parcelles')
    code = models.CharField(max_length=30)
    nom = models.CharField(max_length=150)
    variete = models.CharField(max_length=100)
    superficie_ha = models.DecimalField(max_digits=8, decimal_places=2)

    class Meta:
        unique_together = ('exploitation', 'code')


class Campagne(models.Model):
    parcelle = models.ForeignKey(Parcelle, on_delete=models.CASCADE, related_name='campagnes')
    libelle = models.CharField(max_length=150)
    date_debut = models.DateField()
    date_fin = models.DateField(null=True, blank=True)


class Recolte(models.Model):
    campagne = models.ForeignKey(Campagne, on_delete=models.PROTECT, related_name='recoltes')
    date_recolte = models.DateField()
    quantite_kg = models.DecimalField(max_digits=10, decimal_places=2)


class Lot(models.Model):
    exploitation = models.ForeignKey(Exploitation, on_delete=models.CASCADE, related_name='lots')
    code = models.CharField(max_length=30, unique=True)
    poids_total_kg = models.DecimalField(max_digits=10, decimal_places=2)
    qualite = models.CharField(max_length=30, blank=True)
    statut = models.CharField(max_length=20, default='ouvert')
    recoltes = models.ManyToManyField(Recolte, through='LotRecolte', related_name='lots')
    created_at = models.DateTimeField(auto_now_add=True)


class LotRecolte(models.Model):
    lot = models.ForeignKey(Lot, on_delete=models.CASCADE)
    recolte = models.ForeignKey(Recolte, on_delete=models.PROTECT)
    quantite_kg = models.DecimalField(max_digits=10, decimal_places=2)
