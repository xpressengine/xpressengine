// XE modules share a synchronous mutation API and promise-based actions.
export default class Store {
  constructor(modules) {
    this.state = {}
    this.getters = {}
    this.actions = Object.create(null)
    this.mutations = Object.create(null)
    this.subscribers = new Set()
    this.actionSubscribers = new Set()
    for (const [namespace, module] of Object.entries(modules)) {
      this.register(namespace, module)
    }
  }

  register(namespace, { state, getters = {}, actions = {}, mutations = {} }) {
    this.state[namespace] = state
    const qualify = type => type.includes('/') ? type : `${namespace}/${type}`
    const context = {
      state,
      rootState: this.state,
      getters: {},
      rootGetters: this.getters,
      dispatch: (type, payload) => this.dispatch(qualify(type), payload),
      commit: (type, payload) => this.commit(qualify(type), payload)
    }
    for (const [name, getter] of Object.entries(getters)) {
      const descriptor = {
        enumerable: true,
        get: () => getter(state, context.getters, this.state, this.getters)
      }
      Object.defineProperty(context.getters, name, descriptor)
      Object.defineProperty(this.getters, qualify(name), descriptor)
    }
    for (const [name, action] of Object.entries(actions)) {
      this.actions[qualify(name)] = payload => action(context, payload)
    }
    for (const [name, mutation] of Object.entries(mutations)) {
      this.mutations[qualify(name)] = payload => mutation(state, payload)
    }
  }

  async dispatch(type, payload) {
    const result = await this.actions[type](payload)
    for (const subscriber of this.actionSubscribers) subscriber.after({ type, payload }, this.state)
    return result
  }

  commit(type, payload) {
    this.mutations[type](payload)
    for (const subscriber of this.subscribers) subscriber({ type, payload }, this.state)
  }

  subscribe(subscriber) {
    this.subscribers.add(subscriber)
    return () => this.subscribers.delete(subscriber)
  }

  subscribeAction(subscriber) {
    this.actionSubscribers.add(subscriber)
    return () => this.actionSubscribers.delete(subscriber)
  }
}
