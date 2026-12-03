from workers import WorkerEntrypoint, Response


class Default(WorkerEntrypoint):
    async def fetch(self, request):
        """Serve a interface estática do IFTO Organiza pelo binding de assets."""
        return await self.env.ASSETS.fetch(request)
